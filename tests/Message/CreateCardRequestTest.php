<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\Message\CreateCardRequest;
use Omnipay\Bancard\Message\PurchaseResponse;
use Omnipay\Bancard\Tests\TestCase;

class CreateCardRequestTest extends TestCase
{
    protected CreateCardRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new CreateCardRequest($this->getHttpClient(), $this->getHttpRequest());
        $this->request->initialize(array_merge($this->getDefaultOptions(), [
            'cardId' => '42',
            'userId' => 'user_abc',
            'returnUrl' => 'https://example.com/cards/return',
        ]));
    }

    public function testGetData(): void
    {
        $data = $this->request->getData();

        $this->assertSame('test_public_key', $data['public_key']);
        $this->assertSame(42, $data['operation']['card_id']);
        $this->assertSame('user_abc', $data['operation']['user_id']);
        $this->assertSame('https://example.com/cards/return', $data['operation']['return_url']);
        $this->assertNotEmpty($data['operation']['token']);
    }

    public function testTokenGeneration(): void
    {
        $data = $this->request->getData();
        $expected = md5('test_private_key' . '42' . 'user_abc' . 'request_new_card');

        $this->assertSame($expected, $data['operation']['token']);
    }

    public function testSendSuccess(): void
    {
        $this->setMockHttpResponse('CardsNewSuccess.txt');
        $response = $this->request->send();

        $this->assertInstanceOf(PurchaseResponse::class, $response);
        $this->assertFalse($response->isSuccessful());
        $this->assertTrue($response->isRedirect());
        $this->assertSame('card_proc_001', $response->getProcessId());
    }

    public function testEndpoint(): void
    {
        $this->setMockHttpResponse('CardsNewSuccess.txt');
        $this->request->send();

        $requests = $this->getMockedRequests();
        $this->assertSame('POST', $requests[0]->getMethod());
        $this->assertStringEndsWith('/vpos/api/0.3/cards/new', (string) $requests[0]->getUri());
    }
}
