<?php

namespace Omnipay\Bancard\Message;

use Omnipay\Bancard\Vpos;
use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Exception\InvalidResponseException;
use Omnipay\Common\Message\AbstractRequest as BaseAbstractRequest;

abstract class AbstractRequest extends BaseAbstractRequest
{
    protected string $liveEndpoint = Vpos::LIVE_URL;
    protected string $testEndpoint = Vpos::TEST_URL;

    /**
     * Get the commerce's public key.
     */
    public function getPublicKey(): ?string
    {
        return $this->getParameter('publicKey');
    }

    /**
     * Set the commerce's public key.
     */
    public function setPublicKey(string $value): self
    {
        return $this->setParameter('publicKey', $value);
    }

    /**
     * Get the commerce's private key.
     */
    public function getPrivateKey(): ?string
    {
        return $this->getParameter('privateKey');
    }

    /**
     * Set the commerce's private key.
     */
    public function setPrivateKey(string $value): self
    {
        return $this->setParameter('privateKey', $value);
    }

    /**
     * Get the ID sent as shop_process_id, which defaults to the transaction ID.
     */
    public function getShopProcessId(): ?string
    {
        return $this->getParameter('shopProcessId') ?? $this->getTransactionId();
    }

    /**
     * Set the ID sent as shop_process_id, instead of the transaction ID.
     */
    public function setShopProcessId(string $value): self
    {
        return $this->setParameter('shopProcessId', $value);
    }

    /**
     * Get the ID of the user who owns the card.
     */
    public function getUserId(): ?string
    {
        return $this->getParameter('userId');
    }

    /**
     * Set the ID of the user who owns the card.
     */
    public function setUserId(string $value): self
    {
        return $this->setParameter('userId', $value);
    }

    /**
     * Get the ID the commerce gave the card.
     */
    public function getCardId(): ?string
    {
        return $this->getParameter('cardId');
    }

    /**
     * Set the ID the commerce gave the card.
     */
    public function setCardId(string $value): self
    {
        return $this->setParameter('cardId', $value);
    }

    /**
     * Get the card's single-use alias token.
     */
    public function getAliasToken(): ?string
    {
        return $this->getParameter('aliasToken');
    }

    /**
     * Set the card's single-use alias token.
     */
    public function setAliasToken(string $value): self
    {
        return $this->setParameter('aliasToken', $value);
    }

    /**
     * Get the electronic invoice data.
     *
     * @return array<string, mixed>|null
     */
    public function getBilling(): ?array
    {
        return $this->getParameter('billing');
    }

    /**
     * Set the electronic invoice data, sent to Bancard as is.
     *
     * @param array<string, mixed> $value The "billing" object of Bancard's spec
     */
    public function setBilling(array $value): self
    {
        return $this->setParameter('billing', $value);
    }

    /**
     * Get the optional response fields to request.
     *
     * @return list<string>|null
     */
    public function getExtraResponseAttributes(): ?array
    {
        return $this->getParameter('extraResponseAttributes');
    }

    /**
     * Set the optional response fields to request (e.g. "confirmation.extra_attributes").
     *
     * @param list<string> $value
     */
    public function setExtraResponseAttributes(array $value): self
    {
        return $this->setParameter('extraResponseAttributes', $value);
    }

    /**
     * Ensure parameters are present.
     *
     * An empty string counts as missing, as Bancard reports it.
     *
     * @param string ...$args Required parameter names
     *
     * @throws InvalidRequestException When a parameter is missing or empty
     */
    public function validate(...$args): void
    {
        parent::validate(...$args);

        foreach ($args as $key) {
            if ($this->getParameter($key) === '') {
                throw new InvalidRequestException("The $key parameter is required");
            }
        }
    }

    /**
     * Ensure a parameter is a non-negative integer that survives an integer cast unchanged.
     *
     * Values like "ORDER-1" or "00123" would be sent as a different ID than
     * the one signed in the token.
     *
     * @throws InvalidRequestException When the parameter is not such an integer
     */
    protected function validateInteger(string $key, int $maxDigits): void
    {
        $value = (string) $this->getParameter($key);

        if (! ctype_digit($value) || strlen($value) > $maxDigits || (string) (int) $value !== $value) {
            throw new InvalidRequestException(
                "The $key parameter must be an integer of at most $maxDigits digits, without leading zeros"
            );
        }
    }

    /**
     * Ensure the ID sent as shop_process_id is a valid integer.
     *
     * @throws InvalidRequestException When it is not
     */
    protected function validateShopProcessId(int $maxDigits = 15): void
    {
        $key = $this->getParameter('shopProcessId') !== null ? 'shopProcessId' : 'transactionId';

        $this->validateInteger($key, $maxDigits);
    }

    /**
     * Get the base URL of the configured environment.
     */
    protected function getBaseUrl(): string
    {
        return $this->getTestMode() ? $this->testEndpoint : $this->liveEndpoint;
    }

    /**
     * Get the endpoint path.
     */
    abstract protected function getEndpoint(): string;

    /**
     * Get the string whose MD5 hash signs the request.
     */
    abstract protected function getTokenData(): string;

    /**
     * Generate the token that authenticates the request.
     */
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

    /**
     * Send a JSON request to Bancard and decode the response.
     *
     * Every method sends the body, DELETE included: it holds the public key
     * and token Bancard authenticates the request with.
     *
     * @param array<string, mixed> $data Request body
     * @return array<string, mixed> Decoded response body
     *
     * @throws InvalidResponseException When the response body is not JSON; the code is the HTTP status
     */
    protected function sendRequest(string $method, string $endpoint, array $data): array
    {
        $url = $this->getBaseUrl() . $endpoint;
        $headers = ['Content-Type' => 'application/json'];

        $httpResponse = $this->httpClient->request($method, $url, $headers, json_encode($data));
        $responseData = json_decode((string) $httpResponse->getBody(), true);

        if (! is_array($responseData)) {
            $status = $httpResponse->getStatusCode();

            throw new InvalidResponseException("Invalid JSON response from Bancard (HTTP $status)", $status);
        }

        return $responseData;
    }
}
