<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\Message\ChargeCardRequest;
use Omnipay\Bancard\Message\ChargeResponse;
use Omnipay\Bancard\Tests\TestCase;
use Omnipay\Common\Exception\InvalidRequestException;

class ChargeCardRequestTest extends TestCase
{
    protected ChargeCardRequest $request;

    /**
     * Create a request with valid parameters.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new ChargeCardRequest($this->getHttpClient(), $this->getHttpRequest());
        $this->request->initialize(array_merge($this->getDefaultOptions(), [
            'amount' => '50000.00',
            'currency' => 'PYG',
            'transactionId' => '99001',
            'userId' => '1001',
            'cardId' => '2',
            'description' => 'Monthly plan',
        ]));
    }

    /**
     * Decode the body of a sent request.
     *
     * @return array<string, mixed>
     */
    private function sentBody(int $index): array
    {
        return json_decode((string) $this->getMockedRequests()[$index]->getBody(), true);
    }

    /**
     * The card's fresh alias token is charged and signed.
     */
    public function testChargesFreshAliasToken(): void
    {
        $this->setMockHttpResponse(['ListCardsSuccess.txt', 'ChargeSuccess.txt']);
        $response = $this->request->send();

        $this->assertInstanceOf(ChargeResponse::class, $response);
        $this->assertTrue($response->isSuccessful());

        $requests = $this->getMockedRequests();
        $this->assertCount(2, $requests);
        $this->assertSame('https://vpos.infonet.com.py:8888/vpos/api/0.3/users/1001/cards', (string) $requests[0]->getUri());
        $this->assertSame('https://vpos.infonet.com.py:8888/vpos/api/0.3/charge', (string) $requests[1]->getUri());

        $operation = $this->sentBody(1)['operation'];
        $this->assertSame('fresh_token_2', $operation['alias_token']);
        $this->assertSame(
            md5('test_private_key' . '99001' . 'charge' . '50000.00' . 'PYG' . 'fresh_token_2'),
            $operation['token']
        );
        $this->assertSame(99001, $operation['shop_process_id']);
        $this->assertSame(1, $operation['number_of_payments']);
    }

    /**
     * An unregistered card is not charged.
     */
    public function testUnknownCardIsNotCharged(): void
    {
        $this->setMockHttpResponse('ListCardsEmpty.txt');
        $response = $this->request->send();

        $this->assertFalse($response->isSuccessful());
        $this->assertFalse($response->isRedirect());
        $this->assertSame(ChargeCardRequest::CARD_NOT_FOUND, $response->getCode());
        $this->assertSame('User 1001 has no registered card 2.', $response->getMessage());
        $this->assertCount(1, $this->getMockedRequests());
    }

    /**
     * When the cards cannot be listed, nothing is charged and Bancard's error is returned.
     */
    public function testListFailureIsReturned(): void
    {
        $this->setMockHttpResponse('ListCardsFailure.txt');
        $response = $this->request->send();

        $this->assertFalse($response->isSuccessful());
        $this->assertSame('InvalidTokenError', $response->getCode());
        $this->assertSame('Token generated is invalid', $response->getMessage());
        $this->assertCount(1, $this->getMockedRequests());
    }

    /**
     * Invalid parameters are rejected before any request.
     *
     * @dataProvider invalidParameterProvider
     */
    public function testInvalidParameters(string $setter, string $value): void
    {
        $this->request->{$setter}($value);

        try {
            $this->request->send();
            $this->fail('The invalid parameter was accepted.');
        } catch (InvalidRequestException) {
            $this->assertCount(0, $this->getMockedRequests());
        }
    }

    /**
     * Setter and invalid value.
     *
     * @return array<string, array{string, string}>
     */
    public static function invalidParameterProvider(): array
    {
        return [
            'empty user ID' => ['setUserId', ''],
            'text user ID' => ['setUserId', 'user_abc'],
            'text card ID' => ['setCardId', 'card_1'],
            'empty description' => ['setDescription', ''],
            'text transaction ID' => ['setTransactionId', 'ORDER-1'],
        ];
    }
}
