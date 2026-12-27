<?php

namespace Omnipay\Bancard\Message;

/**
 * Response carrying a "confirmation" element with the transaction result.
 */
class ConfirmationResponse extends Response
{
    /** Response code of an approved transaction. */
    protected const APPROVED_RESPONSE_CODE = '00';

    /**
     * Check whether the transaction was approved.
     *
     * Status "success" only means Bancard processed the request: declined
     * transactions and charges waiting for 3DS authentication have it too.
     */
    public function isSuccessful(): bool
    {
        return parent::isSuccessful() && $this->getResponseCode() === self::APPROVED_RESPONSE_CODE;
    }

    /**
     * Get the first message, or the transaction's response description.
     */
    public function getMessage(): ?string
    {
        return parent::getMessage() ?? $this->getResponseDescription();
    }

    /**
     * Get the first message's key, or the transaction's response code.
     */
    public function getCode(): ?string
    {
        return parent::getCode() ?? $this->getResponseCode();
    }

    /**
     * Get the confirmation's "response" flag, or the process ID.
     */
    public function getTransactionReference(): ?string
    {
        return $this->getConfirmationData('response')
            ?? $this->getProcessId();
    }

    /**
     * Get the commerce's transaction ID (shop_process_id).
     */
    public function getTransactionId(): ?string
    {
        $shopProcessId = $this->getConfirmationData('shop_process_id');

        return $shopProcessId !== null ? (string) $shopProcessId : null;
    }

    /**
     * Get the authorization number (approved transactions only).
     */
    public function getAuthorizationNumber(): ?string
    {
        return $this->getConfirmationData('authorization_number');
    }

    /**
     * Get the ticket number.
     */
    public function getTicketNumber(): ?string
    {
        return $this->getConfirmationData('ticket_number');
    }

    /**
     * Get the transaction's response code ("00" is approved).
     */
    public function getResponseCode(): ?string
    {
        return $this->getConfirmationData('response_code');
    }

    /**
     * Get the transaction's response description.
     */
    public function getResponseDescription(): ?string
    {
        return $this->getConfirmationData('response_description');
    }

    /**
     * Get the security information (card country, risk index...).
     *
     * @return array<string, mixed>|null
     */
    public function getSecurityInformation(): ?array
    {
        $info = $this->getConfirmationData('security_information');

        return is_array($info) ? $info : null;
    }

    /**
     * Read a field of the confirmation element.
     */
    protected function getConfirmationData(string $key): mixed
    {
        return $this->data['confirmation'][$key] ?? null;
    }
}
