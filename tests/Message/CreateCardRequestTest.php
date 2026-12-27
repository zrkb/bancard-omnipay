<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\CheckoutForm;
use Omnipay\Bancard\Message\CreateCardRequest;
use Omnipay\Bancard\Message\CreateCardResponse;
use Omnipay\Bancard\Tests\TestCase;
use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Exception\RuntimeException;

class CreateCardRequestTest extends TestCase
{
    protected CreateCardRequest $request;

    /**
     * Create a request with valid parameters.
     */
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

    /**
     * The body holds the public key and the signed operation.
     */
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

    /**
     * The token signs the fields Bancard requires for this operation.
     */
    public function testTokenGeneration(): void
    {
        $data = $this->request->getData();
        $expected = md5('test_private_key' . '42' . '1001' . 'request_new_card');

        $this->assertSame($expected, $data['operation']['token']);
    }

    /**
     * A registration is pending until the customer completes the form.
     */
    public function testSendSuccess(): void
    {
        $this->setMockHttpResponse('CardsNewSuccess.txt');
        $response = $this->request->send();

        $this->assertInstanceOf(CreateCardResponse::class, $response);
        $this->assertFalse($response->isSuccessful());
        $this->assertTrue($response->isRedirect());
        $this->assertSame('card_proc_001', $response->getProcessId());
    }

    /**
     * The customer is sent to Bancard's card form, not to its payment page.
     */
    public function testRedirectsToCardForm(): void
    {
        $this->setMockHttpResponse('CardsNewSuccess.txt');
        $response = $this->request->send();

        $this->assertSame(CheckoutForm::Card, $response->getCheckoutForm());
        $this->assertSame(
            'https://vpos.infonet.com.py:8888/checkout/register_card/new?process_id=card_proc_001',
            $response->getRedirectUrl()
        );

        $page = $response->getRedirectResponse();
        $this->assertSame(200, $page->getStatusCode());
        $this->assertStringContainsString(
            '<script src="https://vpos.infonet.com.py:8888/checkout/javascript/dist/bancard-checkout-4.0.0.js"></script>',
            $page->getContent()
        );
        $this->assertStringContainsString(
            '<script>Bancard.Cards.createForm("bancard-checkout", "card_proc_001", {});</script>',
            $page->getContent()
        );
    }

    /**
     * A process ID cannot inject markup or script into the form page.
     */
    public function testProcessIdIsEscapedInFormPage(): void
    {
        $response = new CreateCardResponse($this->request, [
            'status' => 'success',
            'process_id' => '"</script><script>alert(1)//',
        ]);

        $page = $response->getRedirectResponse()->getContent();

        $this->assertStringNotContainsString('</script><script>alert', $page);
        $this->assertStringContainsString('"\u0022\u003C\/script\u003E\u003Cscript\u003Ealert(1)\/\/"', $page);
        $this->assertStringEndsWith('process_id=%22%3C%2Fscript%3E%3Cscript%3Ealert%281%29%2F%2F', $response->getRedirectUrl());
    }

    /**
     * A failed registration has no form.
     */
    public function testSendFailure(): void
    {
        $this->setMockHttpResponse('SingleBuyFailure.txt');
        $response = $this->request->send();

        $this->assertFalse($response->isRedirect());
        $this->assertNull($response->getRedirectUrl());

        $this->expectException(RuntimeException::class);
        $response->getRedirectResponse();
    }

    /**
     * Electronic invoice data is sent as given, and only when set.
     */
    public function testBilling(): void
    {
        $this->assertArrayNotHasKey('billing', $this->request->getData()['operation']);

        $this->request->setBilling(['client_ruc' => '123456-7']);

        $this->assertSame(['client_ruc' => '123456-7'], $this->request->getData()['operation']['billing']);
    }

    /**
     * The request is a POST to the operation's endpoint.
     */
    public function testEndpoint(): void
    {
        $this->setMockHttpResponse('CardsNewSuccess.txt');
        $this->request->send();

        $requests = $this->getMockedRequests();
        $this->assertSame('POST', $requests[0]->getMethod());
        $this->assertStringEndsWith('/vpos/api/0.3/cards/new', (string) $requests[0]->getUri());
    }
}
