<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\Message\CompletePurchaseRequest;
use Omnipay\Bancard\Message\FetchTransactionResponse;
use Omnipay\Bancard\Tests\TestCase;
use Omnipay\Common\Exception\InvalidResponseException;

class CompletePurchaseRequestTest extends TestCase
{
    protected CompletePurchaseRequest $request;

    /**
     * Create a request with valid parameters.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new CompletePurchaseRequest($this->getHttpClient(), $this->getHttpRequest());
        $this->request->initialize(array_merge($this->getDefaultOptions(), [
            'transactionId' => '12345',
        ]));
    }

    /**
     * The body holds the public key and the signed operation.
     */
    public function testGetData(): void
    {
        $data = $this->request->getData();

        $this->assertSame('test_public_key', $data['public_key']);
        $this->assertSame(12345, $data['operation']['shop_process_id']);
        $this->assertNotEmpty($data['operation']['token']);
    }

    /**
     * The token signs the fields Bancard requires for this operation.
     */
    public function testTokenGeneration(): void
    {
        $data = $this->request->getData();
        $expected = md5('test_private_key' . '12345' . 'get_confirmation');

        $this->assertSame($expected, $data['operation']['token']);
    }

    /**
     * An approved payment is successful and exposes the transaction.
     */
    public function testSendSuccess(): void
    {
        $this->setMockHttpResponse('GetConfirmationSuccess.txt');
        $response = $this->request->send();

        $this->assertInstanceOf(FetchTransactionResponse::class, $response);
        $this->assertTrue($response->isSuccessful());
        $this->assertSame('112233', $response->getTransactionReference());
        $this->assertSame('12345', $response->getTransactionId());
        $this->assertSame('654321', $response->getAuthorizationNumber());
        $this->assertSame('112233', $response->getTicketNumber());
        $this->assertSame('00', $response->getResponseCode());
        $this->assertSame('Transaccion aprobada', $response->getResponseDescription());
        $this->assertSame('150000.00', $response->getAmount());
    }

    /**
     * A declined payment has status "success" but must not count as paid.
     */
    public function testSendDeclined(): void
    {
        $this->setMockHttpResponse('GetConfirmationDeclined.txt');
        $response = $this->request->send();

        $this->assertFalse($response->isSuccessful());
        $this->assertSame('12', $response->getResponseCode());
        $this->assertSame('Transaccion invalida', $response->getMessage());
    }

    /**
     * Payment details are requested with extraResponseAttributes and read from the confirmation.
     */
    public function testPaymentDetails(): void
    {
        $this->assertArrayNotHasKey('extra_response_attributes', $this->request->getData()['operation']);

        $this->request->setExtraResponseAttributes(['confirmation.extra_attributes']);
        $this->assertSame(
            ['confirmation.extra_attributes'],
            $this->request->getData()['operation']['extra_response_attributes']
        );

        $this->setMockHttpResponse('GetConfirmationDetails.txt');
        $response = $this->request->send();

        $this->assertSame('credit', $response->getPaymentCardType());
        $this->assertSame('MC', $response->getPaymentCardBrand());
        $this->assertSame('541863******0014', $response->getPaymentMaskedCardNumber());
        $this->assertSame('VPOS-FORM', $response->getPaymentOrigin());
        $this->assertSame('2119288713', $response->getTicketNumber());
        $this->assertSame('PYG', $response->getCurrency());
    }

    /**
     * Payment details are null when Bancard did not send them.
     */
    public function testMissingPaymentDetails(): void
    {
        $this->setMockHttpResponse('GetConfirmationSuccess.txt');
        $response = $this->request->send();

        $this->assertNull($response->getPaymentCardType());
        $this->assertNull($response->getPaymentMaskedCardNumber());
    }

    /**
     * A non-JSON body raises an Omnipay exception carrying the HTTP status.
     */
    public function testSendInvalidJson(): void
    {
        $this->setMockHttpResponse('BadGateway.txt');

        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionCode(502);

        $this->request->send();
    }

    /**
     * The card's security information is exposed.
     */
    public function testSecurityInformation(): void
    {
        $this->setMockHttpResponse('GetConfirmationSuccess.txt');
        $response = $this->request->send();

        $security = $response->getSecurityInformation();
        $this->assertIsArray($security);
        $this->assertSame('PY', $security['card_country']);
        $this->assertSame('visa', $security['card_brand']);
    }

    /**
     * The request is a POST to the operation's endpoint.
     */
    public function testEndpoint(): void
    {
        $this->setMockHttpResponse('GetConfirmationSuccess.txt');
        $this->request->send();

        $requests = $this->getMockedRequests();
        $this->assertSame('POST', $requests[0]->getMethod());
        $this->assertStringEndsWith('/vpos/api/0.3/single_buy/confirmations', (string) $requests[0]->getUri());
    }
}
