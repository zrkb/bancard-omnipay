<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\CheckoutForm;
use Omnipay\Bancard\Message\ChargeRequest;
use Omnipay\Bancard\Message\ChargeResponse;
use Omnipay\Bancard\Tests\TestCase;
use Omnipay\Common\Exception\InvalidRequestException;

class ChargeRequestTest extends TestCase
{
    protected ChargeRequest $request;

    /**
     * Create a request with valid parameters.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new ChargeRequest($this->getHttpClient(), $this->getHttpRequest());
        $this->request->initialize(array_merge($this->getDefaultOptions(), [
            'amount' => '50000.00',
            'currency' => 'PYG',
            'transactionId' => '99001',
            'aliasToken' => 'alias_token_xyz',
            'description' => 'Stored card charge',
        ]));
    }

    /**
     * The body holds the public key and the signed operation.
     */
    public function testGetData(): void
    {
        $data = $this->request->getData();

        $this->assertSame('test_public_key', $data['public_key']);
        $this->assertSame(99001, $data['operation']['shop_process_id']);
        $this->assertSame('50000.00', $data['operation']['amount']);
        $this->assertSame('PYG', $data['operation']['currency']);
        $this->assertSame('alias_token_xyz', $data['operation']['alias_token']);
        $this->assertNotEmpty($data['operation']['token']);
    }

    /**
     * The token signs the fields Bancard requires for this operation.
     */
    public function testTokenGeneration(): void
    {
        $data = $this->request->getData();
        $expected = md5('test_private_key' . '99001' . 'charge' . '50000.00' . 'PYG' . 'alias_token_xyz');

        $this->assertSame($expected, $data['operation']['token']);
    }

    /**
     * An approved charge is successful and exposes the transaction.
     */
    public function testSendSuccess(): void
    {
        $this->setMockHttpResponse('ChargeSuccess.txt');
        $response = $this->request->send();

        $this->assertInstanceOf(ChargeResponse::class, $response);
        $this->assertTrue($response->isSuccessful());
        $this->assertFalse($response->isRedirect());
        $this->assertSame('789012', $response->getTransactionReference());
        $this->assertSame('99001', $response->getTransactionId());
        $this->assertSame('123456', $response->getAuthorizationNumber());
        $this->assertSame('789012', $response->getTicketNumber());
        $this->assertSame('00', $response->getResponseCode());
    }

    /**
     * A declined charge has status "success" but must not count as paid.
     */
    public function testSendDeclined(): void
    {
        $this->setMockHttpResponse('ChargeDeclined.txt');
        $response = $this->request->send();

        $this->assertFalse($response->isSuccessful());
        $this->assertSame('51', $response->getResponseCode());
        $this->assertSame('51', $response->getCode());
        $this->assertSame('Fondos insuficientes', $response->getMessage());
    }

    /**
     * A charge waiting for 3DS authentication has no response code and must not count as paid.
     */
    public function testSendThreeDsRequired(): void
    {
        $this->setMockHttpResponse('ChargeThreeDsRequired.txt');
        $response = $this->request->send();

        $this->assertFalse($response->isSuccessful());
        $this->assertNull($response->getResponseCode());
        $this->assertTrue($response->isRedirect());
        $this->assertSame('3ds_proc_001', $response->getProcessId());
        $this->assertSame(CheckoutForm::ThreeDs, $response->getCheckoutForm());
        $this->assertSame(
            'https://vpos.infonet.com.py:8888/checkout/charge_3ds/new?process_id=3ds_proc_001',
            $response->getRedirectUrl()
        );
        $this->assertStringContainsString(
            'Bancard.Charge3DS.createForm("bancard-checkout", "3ds_proc_001", {});',
            $response->getRedirectResponse()->getContent()
        );
    }

    /**
     * A declined charge has a result, so there is nothing left to authenticate.
     */
    public function testDeclinedChargeIsNotRedirect(): void
    {
        $response = new ChargeResponse($this->request, [
            'status' => 'success',
            'confirmation' => ['response_code' => '51', 'process_id' => '3ds_proc_001'],
        ]);

        $this->assertFalse($response->isSuccessful());
        $this->assertFalse($response->isRedirect());
        $this->assertNull($response->getRedirectUrl());
    }

    /**
     * Charges ask for the 3DS process ID and use a single installment by default.
     */
    public function testDefaultOperationFields(): void
    {
        $operation = $this->request->getData()['operation'];

        $this->assertSame(1, $operation['number_of_payments']);
        $this->assertSame(['confirmation.process_id'], $operation['extra_response_attributes']);
        $this->assertSame('Stored card charge', $operation['additional_data']);

        foreach (['return_url', 'iva_amount', 'preauthorization', 'billing'] as $field) {
            $this->assertArrayNotHasKey($field, $operation);
        }
    }

    /**
     * Optional parameters are sent in Bancard's format.
     */
    public function testOptionalOperationFields(): void
    {
        $this->request->setNumberOfPayments(3);
        $this->request->setReturnUrl('https://example.com/return');
        $this->request->setIvaAmount('4545.5');
        $this->request->setPreauthorization(true);
        $this->request->setAdditionalData('');
        $this->request->setBilling(['client_ruc' => '123456-7']);
        $this->request->setExtraResponseAttributes(['confirmation.extra_attributes', 'confirmation.process_id']);

        $operation = $this->request->getData()['operation'];

        $this->assertSame(3, $operation['number_of_payments']);
        $this->assertSame('https://example.com/return', $operation['return_url']);
        $this->assertSame('4545.50', $operation['iva_amount']);
        $this->assertSame('S', $operation['preauthorization']);
        $this->assertSame('', $operation['additional_data']);
        $this->assertSame(['client_ruc' => '123456-7'], $operation['billing']);
        $this->assertSame(
            ['confirmation.process_id', 'confirmation.extra_attributes'],
            $operation['extra_response_attributes']
        );
    }

    /**
     * A charge has at least one installment.
     */
    public function testNumberOfPaymentsMustBePositive(): void
    {
        $this->request->setNumberOfPayments(0);

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('The numberOfPayments parameter must be at least 1');

        $this->request->getData();
    }

    /**
     * Bancard rejects charges with a missing or empty description.
     *
     * @dataProvider emptyDescriptionProvider
     */
    public function testDescriptionIsRequired(?string $description): void
    {
        $this->request->setDescription($description);

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('The description parameter is required');

        $this->request->getData();
    }

    /**
     * Descriptions Bancard treats as missing.
     *
     * @return array<string, array{string|null}>
     */
    public static function emptyDescriptionProvider(): array
    {
        return [
            'null' => [null],
            'empty string' => [''],
        ];
    }

    /**
     * The request is a POST to the operation's endpoint.
     */
    public function testEndpoint(): void
    {
        $this->setMockHttpResponse('ChargeSuccess.txt');
        $this->request->send();

        $requests = $this->getMockedRequests();
        $this->assertSame('POST', $requests[0]->getMethod());
        $this->assertStringEndsWith('/vpos/api/0.3/charge', (string) $requests[0]->getUri());
    }
}
