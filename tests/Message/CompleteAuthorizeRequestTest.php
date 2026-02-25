<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\Message\CompleteAuthorizeRequest;
use Omnipay\Bancard\Message\Response;
use Omnipay\Bancard\Tests\TestCase;

class CompleteAuthorizeRequestTest extends TestCase
{
    protected CompleteAuthorizeRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new CompleteAuthorizeRequest($this->getHttpClient(), $this->getHttpRequest());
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
        $expected = md5('test_private_key' . '12345' . 'pre-authorization-confirm');

        $this->assertSame($expected, $data['operation']['token']);
    }

    public function testSendSuccess(): void
    {
        $this->setMockHttpResponse('RollbackSuccess.txt');
        $response = $this->request->send();

        $this->assertInstanceOf(Response::class, $response);
        $this->assertTrue($response->isSuccessful());
    }

    public function testEndpoint(): void
    {
        $this->setMockHttpResponse('RollbackSuccess.txt');
        $this->request->send();

        $requests = $this->getMockedRequests();
        $this->assertSame('POST', $requests[0]->getMethod());
        $this->assertStringEndsWith('/vpos/api/0.3/preauthorizations/confirm', (string) $requests[0]->getUri());
    }
}
