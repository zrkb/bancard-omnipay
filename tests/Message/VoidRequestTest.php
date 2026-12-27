<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\Message\Response;
use Omnipay\Bancard\Message\VoidRequest;
use Omnipay\Bancard\Tests\TestCase;
use Omnipay\Common\Exception\InvalidRequestException;

class VoidRequestTest extends TestCase
{
    protected VoidRequest $request;

    /**
     * Create a request with valid parameters.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new VoidRequest($this->getHttpClient(), $this->getHttpRequest());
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
     * A non-integer transaction ID would be sent as 0 and target the wrong payment.
     */
    public function testTransactionIdMustBeInteger(): void
    {
        $this->request->setTransactionId('ORDER-1');

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('The transactionId parameter must be an integer');

        $this->request->getData();
    }

    /**
     * The token signs the fields Bancard requires for this operation.
     */
    public function testTokenGeneration(): void
    {
        $data = $this->request->getData();
        $expected = md5('test_private_key' . '12345' . 'rollback' . '0.00');

        $this->assertSame($expected, $data['operation']['token']);
    }

    /**
     * An accepted rollback is successful.
     */
    public function testSendSuccess(): void
    {
        $this->setMockHttpResponse('RollbackSuccess.txt');
        $response = $this->request->send();

        $this->assertInstanceOf(Response::class, $response);
        $this->assertTrue($response->isSuccessful());
        $this->assertSame('Rollback successful', $response->getMessage());
    }

    /**
     * The request is a POST to the operation's endpoint.
     */
    public function testEndpoint(): void
    {
        $this->setMockHttpResponse('RollbackSuccess.txt');
        $this->request->send();

        $requests = $this->getMockedRequests();
        $this->assertSame('POST', $requests[0]->getMethod());
        $this->assertStringEndsWith('/vpos/api/0.3/single_buy/rollback', (string) $requests[0]->getUri());
    }
}
