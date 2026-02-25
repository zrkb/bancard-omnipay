<?php

namespace Omnipay\Bancard;

use Omnipay\Bancard\Message\ChargeRequest;
use Omnipay\Bancard\Message\CompleteAuthorizeRequest;
use Omnipay\Bancard\Message\CompletePurchaseRequest;
use Omnipay\Bancard\Message\CreateCardRequest;
use Omnipay\Bancard\Message\DeleteCardRequest;
use Omnipay\Bancard\Message\FetchTransactionRequest;
use Omnipay\Bancard\Message\PurchaseRequest;
use Omnipay\Bancard\Message\VoidRequest;
use Omnipay\Common\AbstractGateway;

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

    public function purchase(array $options = []): \Omnipay\Common\Message\RequestInterface
    {
        if (! empty($options['aliasToken']) || ! empty($options['cardReference'])) {
            if (! empty($options['cardReference']) && empty($options['aliasToken'])) {
                $options['aliasToken'] = $options['cardReference'];
            }

            return $this->createRequest(ChargeRequest::class, $options);
        }

        return $this->createRequest(PurchaseRequest::class, $options);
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
