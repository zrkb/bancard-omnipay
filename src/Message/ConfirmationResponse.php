<?php

namespace Omnipay\Bancard\Message;

/**
 * Response carrying a "confirmation" element with the transaction result.
 */
class ConfirmationResponse extends Response
{
    use ConfirmationDetails;

    /**
     * Check whether the transaction was approved.
     *
     * Status "success" only means Bancard processed the request: declined
     * transactions and charges waiting for 3DS authentication have it too.
     */
    public function isSuccessful(): bool
    {
        return $this->hasSuccessStatus() && $this->isApproved();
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
     * Read a field of the confirmation element.
     */
    protected function getConfirmationData(string $key): mixed
    {
        return $this->data['confirmation'][$key] ?? null;
    }
}
