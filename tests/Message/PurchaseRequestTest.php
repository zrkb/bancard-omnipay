<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\CheckoutForm;
use Omnipay\Bancard\Message\PurchaseRequest;
use Omnipay\Bancard\Message\PurchaseResponse;
use Omnipay\Bancard\Tests\TestCase;
use Omnipay\Common\Exception\InvalidRequestException;

class PurchaseRequestTest extends TestCase
{
    protected PurchaseRequest $request;

    /**
     * Create a request with valid parameters.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new PurchaseRequest($this->getHttpClient(), $this->getHttpRequest());
        $this->request->initialize(array_merge($this->getDefaultOptions(), [
            'amount' => '150000.00',
            'currency' => 'PYG',
            'transactionId' => '12345',
            'returnUrl' => 'https://example.com/return',
            'cancelUrl' => 'https://example.com/cancel',
            'description' => 'Test payment',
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
        $this->assertSame('150000.00', $data['operation']['amount']);
        $this->assertSame('PYG', $data['operation']['currency']);
        $this->assertSame('https://example.com/return', $data['operation']['return_url']);
        $this->assertSame('https://example.com/cancel', $data['operation']['cancel_url']);
        $this->assertSame('Test payment', $data['operation']['description']);
        $this->assertNotEmpty($data['operation']['token']);
    }

    /**
     * IDs that change when cast to an integer would be sent as a different payment.
     *
     * @dataProvider invalidTransactionIdProvider
     */
    public function testTransactionIdMustBeInteger(string $transactionId): void
    {
        $this->request->setTransactionId($transactionId);

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('The transactionId parameter must be an integer');

        $this->request->getData();
    }

    /**
     * Transaction IDs outside Bancard's "Entero (15)".
     *
     * @return array<string, array{string}>
     */
    public static function invalidTransactionIdProvider(): array
    {
        return [
            'text' => ['ORDER-1'],
            'negative' => ['-5'],
            'decimal' => ['1.5'],
            'leading zero' => ['00123'],
            '16 digits' => ['1234567890123456'],
        ];
    }

    /**
     * An explicit shopProcessId is the ID sent, so it is the one validated.
     */
    public function testShopProcessIdMustBeInteger(): void
    {
        $this->request->setShopProcessId('ORDER-1');

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('The shopProcessId parameter must be an integer');

        $this->request->getData();
    }

    /**
     * The longest shop_process_id Bancard accepts is sent unchanged.
     */
    public function testTransactionIdMaxLength(): void
    {
        $this->request->setTransactionId('123456789012345');

        $this->assertSame(123456789012345, $this->request->getData()['operation']['shop_process_id']);
    }

    /**
     * The token signs the fields Bancard requires for this operation.
     */
    public function testTokenGeneration(): void
    {
        $data = $this->request->getData();
        $expected = md5('test_private_key' . '12345' . '150000.00' . 'PYG');

        $this->assertSame($expected, $data['operation']['token']);
    }

    /**
     * A payment is pending until the customer completes it.
     */
    public function testSendSuccess(): void
    {
        $this->setMockHttpResponse('SingleBuySuccess.txt');
        $response = $this->request->send();

        $this->assertInstanceOf(PurchaseResponse::class, $response);
        $this->assertFalse($response->isSuccessful());
        $this->assertTrue($response->isRedirect());
        $this->assertSame('abc123def456', $response->getProcessId());
        $this->assertStringContainsString('process_id=abc123def456', $response->getRedirectUrl());
        $this->assertSame('GET', $response->getRedirectMethod());
    }

    /**
     * Card payments are redirected to the full-page payment page of each environment.
     *
     * @dataProvider paymentPageProvider
     */
    public function testRedirectsToPaymentPage(bool $testMode, string $url): void
    {
        $this->request->setTestMode($testMode);
        $this->setMockHttpResponse('SingleBuySuccess.txt');
        $response = $this->request->send();

        $this->assertSame(CheckoutForm::Payment, $response->getCheckoutForm());
        $this->assertSame($url, $response->getRedirectUrl());
        $this->assertSame(302, $response->getRedirectResponse()->getStatusCode());
        $this->assertSame($url, $response->getRedirectResponse()->headers->get('Location'));
    }

    /**
     * Test mode and payment page URL.
     *
     * @return array<string, array{bool, string}>
     */
    public static function paymentPageProvider(): array
    {
        return [
            'staging' => [true, 'https://vpos.infonet.com.py:8888/payment/single_buy?process_id=abc123def456'],
            'production' => [false, 'https://vpos.infonet.com.py/payment/single_buy?process_id=abc123def456'],
        ];
    }

    /**
     * A preauthorization is flagged and completed in the payment form, not on the full-page payment page.
     */
    public function testPreauthorization(): void
    {
        $this->assertArrayNotHasKey('preauthorization', $this->request->getData()['operation']);

        $this->request->setPreauthorization(true);
        $this->assertSame('S', $this->request->getData()['operation']['preauthorization']);

        $this->setMockHttpResponse('SingleBuySuccess.txt');
        $response = $this->request->send();

        $this->assertSame(
            'https://vpos.infonet.com.py:8888/checkout/new?process_id=abc123def456',
            $response->getRedirectUrl()
        );
        $this->assertStringContainsString(
            'Bancard.Checkout.createForm("bancard-checkout", "abc123def456", {});',
            $response->getRedirectResponse()->getContent()
        );
    }

    /**
     * A Zimple payment sends the wallet's phone number and is completed in its own form.
     */
    public function testZimple(): void
    {
        $this->assertArrayNotHasKey('zimple', $this->request->getData()['operation']);

        $this->request->setZimplePhone('0981123456');

        $operation = $this->request->getData()['operation'];
        $this->assertSame('S', $operation['zimple']);
        $this->assertSame('0981123456', $operation['additional_data']);
        $this->assertSame('Test payment', $operation['description']);

        $this->setMockHttpResponse('SingleBuySuccess.txt');
        $response = $this->request->send();

        $this->assertStringContainsString('/checkout/zimple/new?process_id=', $response->getRedirectUrl());
        $this->assertStringContainsString('Bancard.Zimple.createForm(', $response->getRedirectResponse()->getContent());
    }

    /**
     * An empty Zimple phone is rejected instead of starting a card payment.
     */
    public function testZimplePhoneCannotBeEmpty(): void
    {
        $this->request->setZimplePhone('');

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('The zimplePhone parameter is required');

        $this->request->getData();
    }

    /**
     * Optional parameters are sent in Bancard's format.
     */
    public function testOptionalOperationFields(): void
    {
        $this->request->setIvaAmount('13636');
        $this->request->setAdditionalData('promotion');
        $this->request->setBilling(['client_ruc' => '123456-7']);
        $this->request->setExtraResponseAttributes(['payment_card_type']);

        $operation = $this->request->getData()['operation'];

        $this->assertSame('13636.00', $operation['iva_amount']);
        $this->assertSame('promotion', $operation['additional_data']);
        $this->assertSame(['client_ruc' => '123456-7'], $operation['billing']);
        $this->assertSame(['payment_card_type'], $operation['extra_response_attributes']);
    }

    /**
     * IVA amounts Bancard cannot represent are rejected.
     *
     * @dataProvider invalidIvaAmountProvider
     */
    public function testInvalidIvaAmount(string $ivaAmount): void
    {
        $this->request->setIvaAmount($ivaAmount);

        $this->expectException(InvalidRequestException::class);

        $this->request->getData();
    }

    /**
     * Invalid IVA amounts.
     *
     * @return array<string, array{string}>
     */
    public static function invalidIvaAmountProvider(): array
    {
        return [
            'empty' => [''],
            'text' => ['abc'],
            'negative' => ['-1'],
            'three decimals' => ['1.005'],
            'thousands separator' => ['1,000'],
        ];
    }

    /**
     * Test mode redirects to staging.
     */
    public function testSendSuccessRedirectUrlTestMode(): void
    {
        $this->setMockHttpResponse('SingleBuySuccess.txt');
        $response = $this->request->send();

        $this->assertStringContainsString(':8888', $response->getRedirectUrl());
    }

    /**
     * A rejected request has no redirect and holds the reason.
     */
    public function testSendFailure(): void
    {
        $this->setMockHttpResponse('SingleBuyFailure.txt');
        $response = $this->request->send();

        $this->assertFalse($response->isSuccessful());
        $this->assertFalse($response->isRedirect());
        $this->assertNull($response->getRedirectUrl());
        $this->assertSame('Invalid operation', $response->getMessage());
        $this->assertSame('InvalidOperationError', $response->getCode());
    }

    /**
     * The request is a POST to the operation's endpoint.
     */
    public function testEndpoint(): void
    {
        $this->setMockHttpResponse('SingleBuySuccess.txt');
        $this->request->send();

        $requests = $this->getMockedRequests();
        $this->assertCount(1, $requests);
        $this->assertSame('POST', $requests[0]->getMethod());
        $this->assertStringEndsWith('/vpos/api/0.3/single_buy', (string) $requests[0]->getUri());
    }
}
