<?php

namespace Omnipay\Bancard\Message;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Exception\InvalidResponseException;
use Omnipay\Common\Message\NotificationInterface;
use Symfony\Component\HttpFoundation\Request as HttpRequest;

/**
 * Payment confirmation Bancard POSTs to the commerce's confirmation URL.
 *
 * Every getter verifies the token first, so data from a forged or malformed
 * notification is never returned. Answer verified notifications with HTTP 200
 * and ACKNOWLEDGEMENT as JSON, within 30 seconds.
 */
class Notification implements NotificationInterface
{
    use ConfirmationDetails;

    /** Body Bancard expects in the answer. */
    public const ACKNOWLEDGEMENT = ['status' => 'success'];

    /** @var array<string, mixed>|null Verified operation */
    private ?array $operation = null;

    /**
     * Create a notification from the current HTTP request.
     */
    public function __construct(
        private HttpRequest $httpRequest,
        #[\SensitiveParameter]
        private string $privateKey,
    ) {
    }

    /**
     * Get the verified operation Bancard sent.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidRequestException When the gateway has no private key
     * @throws InvalidResponseException When the notification is malformed or its token does not match
     */
    public function getData(): array
    {
        return $this->operation ??= $this->verify();
    }

    /**
     * Get the transaction status: completed when approved, failed otherwise.
     *
     * @throws InvalidResponseException
     */
    public function getTransactionStatus(): string
    {
        return $this->isApproved() ? self::STATUS_COMPLETED : self::STATUS_FAILED;
    }

    /**
     * Get the transaction's response description.
     *
     * @throws InvalidResponseException
     */
    public function getMessage(): ?string
    {
        return $this->getResponseDescription();
    }

    /**
     * Get the result of generating the electronic invoice.
     *
     * @return array<string, mixed>|null
     *
     * @throws InvalidResponseException
     */
    public function getBillingResponse(): ?array
    {
        $billing = $this->getConfirmationData('billing_response');

        return is_array($billing) ? $billing : null;
    }

    /**
     * Get the electronic invoice number (e.g. "001-001-0002563").
     *
     * @throws InvalidResponseException
     */
    public function getInvoiceNumber(): ?string
    {
        return $this->toString($this->getBillingResponse()['data']['invoice_number'] ?? null);
    }

    /**
     * Get the electronic invoice's control code (CDC).
     *
     * @throws InvalidResponseException
     */
    public function getCdc(): ?string
    {
        $data = $this->getBillingResponse()['data'] ?? null;

        // Bancard's spec example spells the key "cdc " (trailing space).
        return $this->toString($data['cdc'] ?? $data['cdc '] ?? null);
    }

    /**
     * Read a field of the verified operation.
     *
     * @throws InvalidResponseException
     */
    protected function getConfirmationData(string $key): mixed
    {
        return $this->getData()[$key] ?? null;
    }

    /**
     * Decode the HTTP request and check its token.
     *
     * @return array<string, mixed> Verified operation
     *
     * @throws InvalidRequestException
     * @throws InvalidResponseException
     */
    private function verify(): array
    {
        // Without a key anyone could compute the token.
        if ($this->privateKey === '') {
            throw new InvalidRequestException('The privateKey parameter is required');
        }

        $body = json_decode((string) $this->httpRequest->getContent(), true);
        $operation = is_array($body) ? $body['operation'] ?? null : null;

        if (! is_array($operation)) {
            throw new InvalidResponseException('Invalid notification: expected a JSON object with an "operation" object');
        }

        $token = $operation['token'] ?? null;
        $transactionId = $this->toString($operation['shop_process_id'] ?? null);
        $amount = $this->normalizeAmount($operation['amount'] ?? null);
        $currency = $this->toString($operation['currency'] ?? null);

        if (! is_string($token) || $transactionId === null || $amount === null || $currency === null) {
            throw new InvalidResponseException('Invalid notification: a signed field is missing or invalid');
        }

        if (! hash_equals(md5($this->privateKey . $transactionId . 'confirm' . $amount . $currency), $token)) {
            throw new InvalidResponseException('Invalid notification: the token does not match');
        }

        return $operation;
    }

    /**
     * Format an amount with two decimals as Bancard signs it, or return null when it is invalid.
     */
    private function normalizeAmount(mixed $amount): ?string
    {
        $amount = $this->toString($amount);

        if ($amount === null || preg_match('/^(\d+)(?:\.(\d{1,2}))?$/D', $amount, $matches) !== 1) {
            return null;
        }

        return $matches[1] . '.' . str_pad($matches[2] ?? '', 2, '0');
    }
}
