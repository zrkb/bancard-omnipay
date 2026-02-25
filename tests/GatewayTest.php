<?php

namespace Omnipay\Bancard\Tests;

use Omnipay\Bancard\Gateway;
use Omnipay\Bancard\Message\ChargeRequest;
use Omnipay\Bancard\Message\CompleteAuthorizeRequest;
use Omnipay\Bancard\Message\CompletePurchaseRequest;
use Omnipay\Bancard\Message\CreateCardRequest;
use Omnipay\Bancard\Message\DeleteCardRequest;
use Omnipay\Bancard\Message\FetchTransactionRequest;
use Omnipay\Bancard\Message\PurchaseRequest;
use Omnipay\Bancard\Message\VoidRequest;

class GatewayTest extends TestCase
{
    protected Gateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gateway = new Gateway($this->getHttpClient(), $this->getHttpRequest());
        $this->gateway->initialize($this->getDefaultOptions());
    }

    public function testGatewayName(): void
    {
        $this->assertSame('Bancard', $this->gateway->getName());
    }

    public function testDefaultParameters(): void
    {
        $this->assertSame('PYG', $this->gateway->getCurrency());
        $this->assertTrue($this->gateway->getTestMode());
        $this->assertSame('test_public_key', $this->gateway->getPublicKey());
        $this->assertSame('test_private_key', $this->gateway->getPrivateKey());
    }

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

    public function testCompletePurchase(): void
    {
        $request = $this->gateway->completePurchase([
            'transactionId' => '12345',
        ]);

        $this->assertInstanceOf(CompletePurchaseRequest::class, $request);
    }

    public function testFetchTransaction(): void
    {
        $request = $this->gateway->fetchTransaction([
            'transactionId' => '12345',
        ]);

        $this->assertInstanceOf(FetchTransactionRequest::class, $request);
    }

    public function testVoid(): void
    {
        $request = $this->gateway->void([
            'transactionId' => '12345',
        ]);

        $this->assertInstanceOf(VoidRequest::class, $request);
    }

    public function testCreateCard(): void
    {
        $request = $this->gateway->createCard([
            'cardId' => '1',
            'userId' => 'user123',
        ]);

        $this->assertInstanceOf(CreateCardRequest::class, $request);
    }

    public function testDeleteCard(): void
    {
        $request = $this->gateway->deleteCard([
            'userId' => 'user123',
            'aliasToken' => 'token_abc',
        ]);

        $this->assertInstanceOf(DeleteCardRequest::class, $request);
    }

    public function testCompleteAuthorize(): void
    {
        $request = $this->gateway->completeAuthorize([
            'transactionId' => '12345',
        ]);

        $this->assertInstanceOf(CompleteAuthorizeRequest::class, $request);
    }
}
