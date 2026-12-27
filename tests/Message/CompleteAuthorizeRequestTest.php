<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\Message\CompleteAuthorizeRequest;
use Omnipay\Bancard\Message\ConfirmationResponse;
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
        $this->setMockHttpResponse('PreauthorizationConfirmSuccess.txt');
        $response = $this->request->send();

        $this->assertInstanceOf(ConfirmationResponse::class, $response);
        $this->assertTrue($response->isSuccessful());
        $this->assertSame('12345', $response->getTransactionId());
        $this->assertSame('00', $response->getResponseCode());
    }

    /**
     * A declined preauthorization confirm must not count as paid.
     */
    public function testSendDeclined(): void
    {
        $this->setMockHttpResponse('GetConfirmationDeclined.txt');
        $response = $this->request->send();

        $this->assertFalse($response->isSuccessful());
        $this->assertSame('12', $response->getResponseCode());
    }

    public function testEndpoint(): void
    {
        $this->setMockHttpResponse('PreauthorizationConfirmSuccess.txt');
        $this->request->send();

        $requests = $this->getMockedRequests();
        $this->assertSame('POST', $requests[0]->getMethod());
        $this->assertStringEndsWith('/vpos/api/0.3/preauthorizations/confirm', (string) $requests[0]->getUri());
    }
}
