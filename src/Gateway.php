<?php

namespace Omnipay\Bancard;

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
use Omnipay\Bancard\Message\Notification;
use Omnipay\Bancard\Message\PurchaseRequest;
use Omnipay\Bancard\Message\VoidRequest;
use Omnipay\Common\AbstractGateway;
use Omnipay\Common\Message\NotificationInterface;

class Gateway extends AbstractGateway
{
    public function getName(): string
    {
        return 'Bancard';
    }

    public function getDefaultParameters(): array
    {
        return [
            'publicKey' => '',
            'privateKey' => '',
            'testMode' => false,
            'currency' => 'PYG',
        ];
    }

    public function getPublicKey(): ?string
    {
        return $this->getParameter('publicKey');
    }

    public function setPublicKey(string $value): self
    {
        return $this->setParameter('publicKey', $value);
    }

    public function getPrivateKey(): ?string
    {
        return $this->getParameter('privateKey');
    }

    public function setPrivateKey(string $value): self
    {
        return $this->setParameter('privateKey', $value);
    }

    /**
     * Get the URL of bancard-checkout.js, to mount Bancard's forms in your own page.
     */
    public function getCheckoutScriptUrl(): string
    {
        return Vpos::checkoutScriptUrl((bool) $this->getTestMode());
    }

    /**
     * Take a payment.
     *
     * With an aliasToken (or cardReference), or a userId and cardId, charges
     * that stored card. Otherwise the customer pays in a Bancard form.
     *
     * @param array<string, mixed> $options
     */
    public function purchase(array $options = []): \Omnipay\Common\Message\RequestInterface
    {
        if (! empty($options['aliasToken']) || ! empty($options['cardReference'])) {
            if (! empty($options['cardReference']) && empty($options['aliasToken'])) {
                $options['aliasToken'] = $options['cardReference'];
            }

            return $this->createRequest(ChargeRequest::class, $options);
        }

        if (! empty($options['cardId'])) {
            return $this->createRequest(ChargeCardRequest::class, $options);
        }

        return $this->createRequest(PurchaseRequest::class, $options);
    }

    /**
     * Reserve funds without taking them. Accepts the same options as purchase().
     *
     * Take the funds with completeAuthorize(), or cancel with void().
     *
     * @param array<string, mixed> $options
     */
    public function authorize(array $options = []): \Omnipay\Common\Message\RequestInterface
    {
        return $this->purchase(['preauthorization' => true] + $options);
    }

    /**
     * Read the payment confirmation Bancard POSTs to the confirmation URL.
     *
     * Its getters throw InvalidResponseException when it was not signed with the private key.
     *
     * @param array<string, mixed> $options
     */
    public function acceptNotification(array $options = []): NotificationInterface
    {
        return new Notification(
            $this->httpRequest,
            (string) ($options['privateKey'] ?? $this->getPrivateKey())
        );
    }

    /**
     * List the cards a user has registered.
     *
     * @param array<string, mixed> $options
     */
    public function listCards(array $options = []): \Omnipay\Common\Message\RequestInterface
    {
        return $this->createRequest(ListCardsRequest::class, $options);
    }

    /**
     * Look up the electronic invoice data registered for a RUC.
     *
     * @param array<string, mixed> $options
     */
    public function fetchBillingClient(array $options = []): \Omnipay\Common\Message\RequestInterface
    {
        return $this->createRequest(FetchBillingClientRequest::class, $options);
    }

    /**
     * Cancel a transaction's electronic invoice.
     *
     * @param array<string, mixed> $options
     */
    public function cancelBilling(array $options = []): \Omnipay\Common\Message\RequestInterface
    {
        return $this->createRequest(CancelBillingRequest::class, $options);
    }

    public function completePurchase(array $options = []): \Omnipay\Common\Message\RequestInterface
    {
        return $this->createRequest(CompletePurchaseRequest::class, $options);
    }

    public function fetchTransaction(array $options = []): \Omnipay\Common\Message\RequestInterface
    {
        return $this->createRequest(FetchTransactionRequest::class, $options);
    }

    public function void(array $options = []): \Omnipay\Common\Message\RequestInterface
    {
        return $this->createRequest(VoidRequest::class, $options);
    }

    public function createCard(array $options = []): \Omnipay\Common\Message\RequestInterface
    {
        return $this->createRequest(CreateCardRequest::class, $options);
    }

    public function deleteCard(array $options = []): \Omnipay\Common\Message\RequestInterface
    {
        return $this->createRequest(DeleteCardRequest::class, $options);
    }

    public function completeAuthorize(array $options = []): \Omnipay\Common\Message\RequestInterface
    {
        return $this->createRequest(CompleteAuthorizeRequest::class, $options);
    }
}
