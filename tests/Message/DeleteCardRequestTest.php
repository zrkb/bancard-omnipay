<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\Message\DeleteCardRequest;
use Omnipay\Bancard\Message\Response;
use Omnipay\Bancard\Tests\TestCase;
use Omnipay\Common\Exception\InvalidRequestException;

class DeleteCardRequestTest extends TestCase
{
    protected DeleteCardRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new DeleteCardRequest($this->getHttpClient(), $this->getHttpRequest());
        $this->request->initialize(array_merge($this->getDefaultOptions(), [
            'userId' => '1001',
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
        $expected = md5('test_private_key' . 'delete_card' . '1001' . 'alias_token_xyz');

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
        $this->assertStringEndsWith('/vpos/api/0.3/users/1001/cards', (string) $requests[0]->getUri());
    }

    /**
     * The DELETE request carries the public key and token Bancard authenticates it with.
     */
    public function testSendsBody(): void
    {
        $this->setMockHttpResponse('DeleteCardSuccess.txt');
        $this->request->send();

        $body = json_decode((string) $this->getMockedRequests()[0]->getBody(), true);

        $this->assertSame($this->request->getData(), $body);
    }

    /**
     * A user ID cannot alter the request path.
     */
    public function testUserIdMustBeInteger(): void
    {
        $this->request->setUserId('../9');

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('The userId parameter must be an integer');

        $this->request->getData();
    }

    /**
     * The user ID is URL-encoded even when sendData() is called without getData().
     */
    public function testUserIdIsEncodedInEndpoint(): void
    {
        $this->setMockHttpResponse('DeleteCardSuccess.txt');
        $this->request->setUserId('1/2?x');
        $this->request->sendData([]);

        $this->assertStringEndsWith('/users/1%2F2%3Fx/cards', (string) $this->getMockedRequests()[0]->getUri());
    }
}
