<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\Message\ChargeRequest;
use Omnipay\Bancard\Message\ChargeResponse;
use Omnipay\Bancard\Tests\TestCase;

class ChargeRequestTest extends TestCase
{
    protected ChargeRequest $request;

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

    public function testTokenGeneration(): void
    {
        $data = $this->request->getData();
        $expected = md5('test_private_key' . '99001' . 'charge' . '50000.00' . 'PYG' . 'alias_token_xyz');

        $this->assertSame($expected, $data['operation']['token']);
    }

    public function testSendSuccess(): void
    {
        $this->setMockHttpResponse('ChargeSuccess.txt');
        $response = $this->request->send();

        $this->assertInstanceOf(ChargeResponse::class, $response);
        $this->assertTrue($response->isSuccessful());
        $this->assertSame('S', $response->getTransactionReference());
        $this->assertSame('99001', $response->getTransactionId());
        $this->assertSame('123456', $response->getAuthorizationNumber());
        $this->assertSame('789012', $response->getTicketNumber());
        $this->assertSame('00', $response->getResponseCode());
    }

    public function testEndpoint(): void
    {
        $this->setMockHttpResponse('ChargeSuccess.txt');
        $this->request->send();

        $requests = $this->getMockedRequests();
        $this->assertSame('POST', $requests[0]->getMethod());
        $this->assertStringEndsWith('/vpos/api/0.3/charge', (string) $requests[0]->getUri());
    }
}
