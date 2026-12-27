<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\Message\ListCardsRequest;
use Omnipay\Bancard\Message\ListCardsResponse;
use Omnipay\Bancard\Tests\TestCase;
use Omnipay\Common\Exception\InvalidRequestException;

class ListCardsRequestTest extends TestCase
{
    protected ListCardsRequest $request;

    /**
     * Create a request with valid parameters.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new ListCardsRequest($this->getHttpClient(), $this->getHttpRequest());
        $this->request->initialize(array_merge($this->getDefaultOptions(), [
            'userId' => '1001',
        ]));
    }

    /**
     * The body holds the public key, user ID and token.
     */
    public function testGetData(): void
    {
        $this->assertSame([
            'public_key' => 'test_public_key',
            'operation' => [
                'token' => md5('test_private_key' . '1001' . 'request_user_cards'),
                'user_id' => '1001',
            ],
        ], $this->request->getData());
    }

    /**
     * Optional response fields are sent when requested.
     */
    public function testExtraResponseAttributes(): void
    {
        $this->request->setExtraResponseAttributes(['cards.bancard_proccesed']);

        $this->assertSame(
            ['cards.bancard_proccesed'],
            $this->request->getData()['operation']['extra_response_attributes']
        );
    }

    /**
     * The user ID must be an integer.
     */
    public function testUserIdMustBeInteger(): void
    {
        $this->request->setUserId('../9');

        $this->expectException(InvalidRequestException::class);

        $this->request->getData();
    }

    /**
     * The cards are posted to the user's endpoint and can be found by ID.
     */
    public function testSendSuccess(): void
    {
        $this->setMockHttpResponse('ListCardsSuccess.txt');
        $response = $this->request->send();

        $this->assertInstanceOf(ListCardsResponse::class, $response);
        $this->assertTrue($response->isSuccessful());
        $this->assertCount(2, $response->getCards());
        $this->assertSame('fresh_token_2', $response->findCard('2')['alias_token']);
        $this->assertNull($response->findCard('3'));
        $this->assertNull($response->findCard(''));

        $sent = $this->getMockedRequests()[0];
        $this->assertSame('POST', $sent->getMethod());
        $this->assertStringEndsWith('/vpos/api/0.3/users/1001/cards', (string) $sent->getUri());
    }

    /**
     * An error response has no cards and holds the reason.
     */
    public function testSendFailure(): void
    {
        $this->setMockHttpResponse('ListCardsFailure.txt');
        $response = $this->request->send();

        $this->assertFalse($response->isSuccessful());
        $this->assertSame([], $response->getCards());
        $this->assertSame('InvalidTokenError', $response->getCode());
    }
}
