<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\Message\DeleteCardRequest;
use Omnipay\Bancard\Message\Response;
use Omnipay\Bancard\Tests\TestCase;

class DeleteCardRequestTest extends TestCase
{
    protected DeleteCardRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new DeleteCardRequest($this->getHttpClient(), $this->getHttpRequest());
        $this->request->initialize(array_merge($this->getDefaultOptions(), [
            'userId' => 'user_abc',
            'aliasToken' => 'alias_token_xyz',
        ]));
    }

    public function testGetData(): void
    {
        $data = $this->request->getData();

        $this->assertSame('test_public_key', $data['public_key']);
        $this->assertSame('alias_token_xyz', $data['operation']['alias_token']);
        $this->assertNotEmpty($data['operation']['token']);
    }

    public function testTokenGeneration(): void
    {
        $data = $this->request->getData();
        $expected = md5('test_private_key' . 'delete_card' . 'user_abc' . 'alias_token_xyz');

        $this->assertSame($expected, $data['operation']['token']);
    }

    public function testSendSuccess(): void
    {
        $this->setMockHttpResponse('DeleteCardSuccess.txt');
        $response = $this->request->send();

        $this->assertInstanceOf(Response::class, $response);
        $this->assertTrue($response->isSuccessful());
        $this->assertSame('Card deleted successfully', $response->getMessage());
    }

    public function testEndpoint(): void
    {
        $this->setMockHttpResponse('DeleteCardSuccess.txt');
        $this->request->send();

        $requests = $this->getMockedRequests();
        $this->assertSame('DELETE', $requests[0]->getMethod());
        $this->assertStringEndsWith('/vpos/api/0.3/users/user_abc/cards', (string) $requests[0]->getUri());
    }
}
