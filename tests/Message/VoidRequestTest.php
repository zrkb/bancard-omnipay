<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\Message\Response;
use Omnipay\Bancard\Message\VoidRequest;
use Omnipay\Bancard\Tests\TestCase;

class VoidRequestTest extends TestCase
{
    protected VoidRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new VoidRequest($this->getHttpClient(), $this->getHttpRequest());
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
        $expected = md5('test_private_key' . '12345' . 'rollback' . '0.00');

        $this->assertSame($expected, $data['operation']['token']);
    }

    public function testSendSuccess(): void
    {
        $this->setMockHttpResponse('RollbackSuccess.txt');
        $response = $this->request->send();

        $this->assertInstanceOf(Response::class, $response);
        $this->assertTrue($response->isSuccessful());
        $this->assertSame('Rollback successful', $response->getMessage());
    }

    public function testEndpoint(): void
    {
        $this->setMockHttpResponse('RollbackSuccess.txt');
        $this->request->send();

        $requests = $this->getMockedRequests();
        $this->assertSame('POST', $requests[0]->getMethod());
        $this->assertStringEndsWith('/vpos/api/0.3/single_buy/rollback', (string) $requests[0]->getUri());
    }
}
