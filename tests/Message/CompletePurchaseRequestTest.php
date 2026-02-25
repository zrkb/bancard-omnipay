<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\Message\CompletePurchaseRequest;
use Omnipay\Bancard\Message\FetchTransactionResponse;
use Omnipay\Bancard\Tests\TestCase;

class CompletePurchaseRequestTest extends TestCase
{
    protected CompletePurchaseRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new CompletePurchaseRequest($this->getHttpClient(), $this->getHttpRequest());
        $this->request->initialize(array_merge($this->getDefaultOptions(), [
            'transactionId' => '12345',
        ]));
    }

    public function testGetData(): void
    {
        $data = $this->request->getData();

        $this->assertSame('test_public_key', $data['public_key']);
        $this->assertSame(12345, $data['operation']['shop_process_id']);
        $this->assertNotEmpty($data['operation']['token']);
    }

    public function testTokenGeneration(): void
    {
        $data = $this->request->getData();
        $expected = md5('test_private_key' . '12345' . 'get_confirmation');

        $this->assertSame($expected, $data['operation']['token']);
    }

    public function testSendSuccess(): void
    {
        $this->setMockHttpResponse('GetConfirmationSuccess.txt');
        $response = $this->request->send();

        $this->assertInstanceOf(FetchTransactionResponse::class, $response);
        $this->assertTrue($response->isSuccessful());
        $this->assertSame('S', $response->getTransactionReference());
        $this->assertSame('12345', $response->getTransactionId());
        $this->assertSame('654321', $response->getAuthorizationNumber());
        $this->assertSame('112233', $response->getTicketNumber());
        $this->assertSame('00', $response->getResponseCode());
        $this->assertSame('Transaccion aprobada', $response->getResponseDescription());
        $this->assertSame('150000.00', $response->getAmount());
    }

    public function testSecurityInformation(): void
    {
        $this->setMockHttpResponse('GetConfirmationSuccess.txt');
        $response = $this->request->send();

        $security = $response->getSecurityInformation();
        $this->assertIsArray($security);
        $this->assertSame('PY', $security['card_country']);
        $this->assertSame('visa', $security['card_brand']);
    }

    public function testEndpoint(): void
    {
        $this->setMockHttpResponse('GetConfirmationSuccess.txt');
        $this->request->send();

        $requests = $this->getMockedRequests();
        $this->assertSame('POST', $requests[0]->getMethod());
        $this->assertStringEndsWith('/vpos/api/0.3/single_buy/confirmations', (string) $requests[0]->getUri());
    }
}
