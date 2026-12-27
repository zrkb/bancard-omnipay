<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\Message\CreateCardRequest;
use Omnipay\Bancard\Message\PurchaseResponse;
use Omnipay\Bancard\Tests\TestCase;
use Omnipay\Common\Exception\InvalidRequestException;

class CreateCardRequestTest extends TestCase
{
    protected CreateCardRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new CreateCardRequest($this->getHttpClient(), $this->getHttpRequest());
        $this->request->initialize(array_merge($this->getDefaultOptions(), [
            'cardId' => '42',
            'userId' => '1001',
            'userCellPhone' => '0981000000',
            'userMail' => 'customer@example.com',
            'returnUrl' => 'https://example.com/cards/return',
        ]));
    }

    public function testGetData(): void
    {
        $data = $this->request->getData();

        $this->assertSame('test_public_key', $data['public_key']);
        $this->assertSame(42, $data['operation']['card_id']);
        $this->assertSame('1001', $data['operation']['user_id']);
        $this->assertSame('0981000000', $data['operation']['user_cell_phone']);
        $this->assertSame('customer@example.com', $data['operation']['user_mail']);
        $this->assertSame('https://example.com/cards/return', $data['operation']['return_url']);
        $this->assertNotEmpty($data['operation']['token']);
    }

    /**
     * Missing contact fields and non-integer IDs are rejected before the request.
     *
     * @dataProvider invalidParameterProvider
     */
    public function testInvalidParameters(string $setter, string $value, string $message): void
    {
        $this->request->{$setter}($value);

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage($message);

        $this->request->getData();
    }

    /**
     * Setter, invalid value and expected exception message.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function invalidParameterProvider(): array
    {
        return [
            'empty phone' => ['setUserCellPhone', '', 'The userCellPhone parameter is required'],
            'empty mail' => ['setUserMail', '', 'The userMail parameter is required'],
            'text card ID' => ['setCardId', 'card_1', 'The cardId parameter must be an integer'],
            'card ID above PHP_INT_MAX' => ['setCardId', '9999999999999999999', 'The cardId parameter must be an integer'],
            'text user ID' => ['setUserId', 'user_abc', 'The userId parameter must be an integer'],
        ];
    }

    public function testTokenGeneration(): void
    {
        $data = $this->request->getData();
        $expected = md5('test_private_key' . '42' . '1001' . 'request_new_card');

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
