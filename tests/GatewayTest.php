<?php

namespace Omnipay\Bancard\Tests;

use Omnipay\Bancard\Gateway;
use Omnipay\Bancard\Message\CancelBillingRequest;
use Omnipay\Bancard\Message\ChargeCardRequest;
use Omnipay\Bancard\Message\ChargeRequest;
use Omnipay\Bancard\Message\CompleteAuthorizeRequest;
use Omnipay\Bancard\Message\CompletePurchaseRequest;
use Omnipay\Bancard\Message\CreateCardRequest;
use Omnipay\Bancard\Message\DeleteCardRequest;
use Omnipay\Bancard\Message\FetchBillingClientRequest;
use Omnipay\Bancard\Message\FetchTransactionRequest;
use Omnipay\Bancard\Message\ListCardsRequest;
use Omnipay\Bancard\Message\PurchaseRequest;
use Omnipay\Bancard\Message\VoidRequest;
use Omnipay\Common\Exception\InvalidResponseException;
use Omnipay\Common\Message\NotificationInterface;
use Symfony\Component\HttpFoundation\Request as HttpRequest;

class GatewayTest extends TestCase
{
    protected Gateway $gateway;

    /**
     * Create a gateway with test credentials.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->gateway = new Gateway($this->getHttpClient(), $this->getHttpRequest());
        $this->gateway->initialize($this->getDefaultOptions());
    }

    /**
     * The gateway is named after Bancard.
     */
    public function testGatewayName(): void
    {
        $this->assertSame('Bancard', $this->gateway->getName());
    }

    /**
     * Parameters are initialized, with PYG as the default currency.
     */
    public function testDefaultParameters(): void
    {
        $this->assertSame('PYG', $this->gateway->getCurrency());
        $this->assertTrue($this->gateway->getTestMode());
        $this->assertSame('test_public_key', $this->gateway->getPublicKey());
        $this->assertSame('test_private_key', $this->gateway->getPrivateKey());
    }

    /**
     * Without a stored card, the customer pays in a form.
     */
    public function testPurchaseReturnsCorrectRequestClass(): void
    {
        $request = $this->gateway->purchase([
            'amount' => '100.00',
            'currency' => 'PYG',
            'transactionId' => '12345',
            'returnUrl' => 'https://example.com/return',
        ]);

        $this->assertInstanceOf(PurchaseRequest::class, $request);
    }

    /**
     * An alias token charges the stored card.
     */
    public function testPurchaseWithAliasTokenReturnsChargeRequest(): void
    {
        $request = $this->gateway->purchase([
            'amount' => '100.00',
            'currency' => 'PYG',
            'transactionId' => '12345',
            'aliasToken' => 'token_abc',
        ]);

        $this->assertInstanceOf(ChargeRequest::class, $request);
    }

    /**
     * Omnipay's cardReference charges the stored card too.
     */
    public function testPurchaseWithCardReferenceReturnsChargeRequest(): void
    {
        $request = $this->gateway->purchase([
            'amount' => '100.00',
            'currency' => 'PYG',
            'transactionId' => '12345',
            'cardReference' => 'card_ref_abc',
        ]);

        $this->assertInstanceOf(ChargeRequest::class, $request);
    }

    /**
     * A user and card ID charge the stored card with a fresh alias token.
     */
    public function testPurchaseWithCardIdReturnsChargeCardRequest(): void
    {
        $request = $this->gateway->purchase(['userId' => '1001', 'cardId' => '1']);

        $this->assertInstanceOf(ChargeCardRequest::class, $request);
        $this->assertSame('1', $request->getCardId());
        $this->assertFalse($request->getPreauthorization());
    }

    /**
     * An alias token already identifies the card, so no other is fetched.
     */
    public function testAliasTokenTakesPrecedenceOverCardId(): void
    {
        $request = $this->gateway->purchase(['userId' => '1001', 'cardId' => '1', 'aliasToken' => 'token_abc']);

        $this->assertSame(ChargeRequest::class, $request::class);
    }

    /**
     * authorize() creates the same requests as purchase(), as preauthorizations.
     *
     * @dataProvider authorizeProvider
     *
     * @param array<string, mixed> $options
     * @param class-string $requestClass
     */
    public function testAuthorize(array $options, string $requestClass): void
    {
        $request = $this->gateway->authorize($options);

        $this->assertSame($requestClass, $request::class);
        $this->assertTrue($request->getPreauthorization());
    }

    /**
     * Options and the request they create.
     *
     * @return array<string, array{array<string, mixed>, class-string}>
     */
    public static function authorizeProvider(): array
    {
        return [
            'form' => [[], PurchaseRequest::class],
            'alias token' => [['aliasToken' => 'token_abc'], ChargeRequest::class],
            'card ID' => [['userId' => '1001', 'cardId' => '1'], ChargeCardRequest::class],
            'cannot be turned off' => [['preauthorization' => false], PurchaseRequest::class],
        ];
    }

    /**
     * Operations outside Omnipay's standard methods.
     */
    public function testBancardOperations(): void
    {
        $this->assertInstanceOf(ListCardsRequest::class, $this->gateway->listCards(['userId' => '1001']));
        $this->assertInstanceOf(
            FetchBillingClientRequest::class,
            $this->gateway->fetchBillingClient(['clientRuc' => '123456-7'])
        );
        $this->assertInstanceOf(
            CancelBillingRequest::class,
            $this->gateway->cancelBilling(['transactionId' => '12345'])
        );
    }

    /**
     * The checkout script comes from the configured environment.
     */
    public function testCheckoutScriptUrl(): void
    {
        $path = '/checkout/javascript/dist/bancard-checkout-4.0.0.js';

        $this->assertSame('https://vpos.infonet.com.py:8888' . $path, $this->gateway->getCheckoutScriptUrl());

        $this->gateway->setTestMode(false);
        $this->assertSame('https://vpos.infonet.com.py' . $path, $this->gateway->getCheckoutScriptUrl());
    }

    /**
     * The notification is read from the gateway's HTTP request and checked with its private key.
     */
    public function testAcceptNotification(): void
    {
        $body = json_encode(['operation' => [
            'token' => md5('test_private_key' . '12345' . 'confirm' . '1000.00' . 'PYG'),
            'shop_process_id' => '12345',
            'amount' => '1000.00',
            'currency' => 'PYG',
            'response_code' => '00',
        ]]);
        $gateway = new Gateway($this->getHttpClient(), HttpRequest::create('/', 'POST', content: $body));

        $gateway->initialize($this->getDefaultOptions());
        $this->assertSame(NotificationInterface::STATUS_COMPLETED, $gateway->acceptNotification()->getTransactionStatus());

        $gateway->setPrivateKey('another_key');
        $this->expectException(InvalidResponseException::class);
        $gateway->acceptNotification()->getTransactionStatus();
    }

    /**
     * completePurchase() creates a confirmation request.
     */
    public function testCompletePurchase(): void
    {
        $request = $this->gateway->completePurchase([
            'transactionId' => '12345',
        ]);

        $this->assertInstanceOf(CompletePurchaseRequest::class, $request);
    }

    /**
     * fetchTransaction() creates a transaction request.
     */
    public function testFetchTransaction(): void
    {
        $request = $this->gateway->fetchTransaction([
            'transactionId' => '12345',
        ]);

        $this->assertInstanceOf(FetchTransactionRequest::class, $request);
    }

    /**
     * void() creates a rollback request.
     */
    public function testVoid(): void
    {
        $request = $this->gateway->void([
            'transactionId' => '12345',
        ]);

        $this->assertInstanceOf(VoidRequest::class, $request);
    }

    /**
     * createCard() creates a card registration request.
     */
    public function testCreateCard(): void
    {
        $request = $this->gateway->createCard([
            'cardId' => '1',
            'userId' => 'user123',
        ]);

        $this->assertInstanceOf(CreateCardRequest::class, $request);
    }

    /**
     * deleteCard() creates a card deletion request.
     */
    public function testDeleteCard(): void
    {
        $request = $this->gateway->deleteCard([
            'userId' => 'user123',
            'aliasToken' => 'token_abc',
        ]);

        $this->assertInstanceOf(DeleteCardRequest::class, $request);
    }

    /**
     * completeAuthorize() creates a preauthorization confirm request.
     */
    public function testCompleteAuthorize(): void
    {
        $request = $this->gateway->completeAuthorize([
            'transactionId' => '12345',
        ]);

        $this->assertInstanceOf(CompleteAuthorizeRequest::class, $request);
    }
}
