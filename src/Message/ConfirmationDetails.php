<?php

namespace Omnipay\Bancard\Message;

/**
 * Getters for a transaction confirmation, shared by responses and notifications.
 */
trait ConfirmationDetails
{
    /**
     * Read a field of the confirmation.
     */
    abstract protected function getConfirmationData(string $key): mixed;

    /**
     * Check whether the transaction's response code is "00" (approved).
     */
    public function isApproved(): bool
    {
        return $this->getResponseCode() === '00';
    }

    /**
     * Get Bancard's reference for the transaction: the ticket number.
     */
    public function getTransactionReference(): ?string
    {
        return $this->getTicketNumber();
    }

    /**
     * Get the commerce's transaction ID (shop_process_id).
     */
    public function getTransactionId(): ?string
    {
        return $this->getConfirmationString('shop_process_id');
    }

    /**
     * Get the authorization number (approved transactions only).
     */
    public function getAuthorizationNumber(): ?string
    {
        return $this->getConfirmationString('authorization_number');
    }

    /**
     * Get the ticket number.
     */
    public function getTicketNumber(): ?string
    {
        return $this->getConfirmationString('ticket_number');
    }

    /**
     * Get the transaction's response code ("00" is approved).
     */
    public function getResponseCode(): ?string
    {
        return $this->getConfirmationString('response_code');
    }

    /**
     * Get the transaction's response description.
     */
    public function getResponseDescription(): ?string
    {
        return $this->getConfirmationString('response_description');
    }

    /**
     * Get the transaction amount as sent by Bancard (e.g. "150000.00").
     */
    public function getAmount(): ?string
    {
        return $this->getConfirmationString('amount');
    }

    /**
     * Get the currency code.
     */
    public function getCurrency(): ?string
    {
        return $this->getConfirmationString('currency');
    }

    /**
     * Get the IVA amount.
     */
    public function getIvaAmount(): ?string
    {
        return $this->getConfirmationString('iva_amount');
    }

    /**
     * Get the IVA ticket number.
     */
    public function getIvaTicketNumber(): ?string
    {
        return $this->getConfirmationString('iva_ticket_number');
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
     * Get the payment card type: "credit", "debit" or "account_debit".
     *
     * Like the other payment details, Bancard only sends it when the request's
     * extraResponseAttributes include "confirmation.extra_attributes".
     */
    public function getPaymentCardType(): ?string
    {
        return $this->getExtraAttribute('payment_card_type');
    }

    /**
     * Get the payment card brand (e.g. "MC", "VS").
     */
    public function getPaymentCardBrand(): ?string
    {
        return $this->getExtraAttribute('payment_card_brand');
    }

    /**
     * Get the masked payment card number (e.g. "541863******0014").
     */
    public function getPaymentMaskedCardNumber(): ?string
    {
        return $this->getExtraAttribute('payment_masked_card_number');
    }

    /**
     * Get the flow the payment came from (e.g. "VPOS-FORM", "VPOS-TOKEN").
     */
    public function getPaymentOrigin(): ?string
    {
        return $this->getExtraAttribute('payment_origin');
    }

    /**
     * Read a field of the confirmation's extra attributes.
     */
    private function getExtraAttribute(string $key): ?string
    {
        $attributes = $this->getConfirmationData('extra_attributes');

        return $this->toString(is_array($attributes) ? $attributes[$key] ?? null : null);
    }

    /**
     * Read a text field of the confirmation.
     */
    private function getConfirmationString(string $key): ?string
    {
        return $this->toString($this->getConfirmationData($key));
    }

    /**
     * Convert a decoded value to string; Bancard may send IDs and codes as numbers.
     */
    private function toString(mixed $value): ?string
    {
        return is_string($value) || is_int($value) || is_float($value) ? (string) $value : null;
    }
}
