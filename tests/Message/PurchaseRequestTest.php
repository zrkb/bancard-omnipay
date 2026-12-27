<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\Message\PurchaseRequest;
use Omnipay\Bancard\Message\PurchaseResponse;
use Omnipay\Bancard\Tests\TestCase;
use Omnipay\Common\Exception\InvalidRequestException;

class PurchaseRequestTest extends TestCase
{
    protected PurchaseRequest $request;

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

    public function testTokenGeneration(): void
    {
        $data = $this->request->getData();
        $expected = md5('test_private_key' . '12345' . '150000.00' . 'PYG');

        $this->assertSame($expected, $data['operation']['token']);
    }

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

    public function testSendSuccessRedirectUrlTestMode(): void
    {
        $this->setMockHttpResponse('SingleBuySuccess.txt');
        $response = $this->request->send();

        $this->assertStringContainsString(':8888', $response->getRedirectUrl());
    }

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
