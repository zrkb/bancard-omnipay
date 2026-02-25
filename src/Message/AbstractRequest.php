<?php

namespace Omnipay\Bancard\Message;

use Omnipay\Common\Message\AbstractRequest as BaseAbstractRequest;

abstract class AbstractRequest extends BaseAbstractRequest
{
    protected string $liveEndpoint = 'https://vpos.infonet.com.py';
    protected string $testEndpoint = 'https://vpos.infonet.com.py:8888';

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

    public function getShopProcessId(): ?string
    {
        return $this->getParameter('shopProcessId') ?? $this->getTransactionId();
    }

    public function setShopProcessId(string $value): self
    {
        return $this->setParameter('shopProcessId', $value);
    }

    public function getUserId(): ?string
    {
        return $this->getParameter('userId');
    }

    public function setUserId(string $value): self
    {
        return $this->setParameter('userId', $value);
    }

    public function getCardId(): ?string
    {
        return $this->getParameter('cardId');
    }

    public function setCardId(string $value): self
    {
        return $this->setParameter('cardId', $value);
    }

    public function getAliasToken(): ?string
    {
        return $this->getParameter('aliasToken');
    }

    public function setAliasToken(string $value): self
    {
        return $this->setParameter('aliasToken', $value);
    }

    protected function getBaseUrl(): string
    {
        return $this->getTestMode() ? $this->testEndpoint : $this->liveEndpoint;
    }

    abstract protected function getEndpoint(): string;

    abstract protected function getTokenData(): string;

    protected function generateToken(): string
    {
        return md5($this->getTokenData());
    }

    /**
     * Format amount as string with two decimal places (e.g., "100.00").
     */
    protected function formatAmount(): string
    {
        return number_format((float) $this->getAmount(), 2, '.', '');
    }

    protected function sendRequest(string $method, string $endpoint, array $data): array
    {
        $url = $this->getBaseUrl() . $endpoint;
        $headers = ['Content-Type' => 'application/json'];
        $body = $method !== 'DELETE' ? json_encode($data) : null;

        $httpResponse = $this->httpClient->request($method, $url, $headers, $body);

        return json_decode($httpResponse->getBody()->getContents(), true);
    }
}
