<?php

namespace Omnipay\Bancard\Message;

use Omnipay\Common\Exception\InvalidRequestException;

/**
 * Parameters shared by single buys and charges.
 */
abstract class AbstractPaymentRequest extends AbstractRequest
{
    /**
     * Get the additional data; the description is sent when it is not set.
     */
    public function getAdditionalData(): ?string
    {
        return $this->getParameter('additionalData');
    }

    /**
     * Set the additional data.
     */
    public function setAdditionalData(string $value): self
    {
        return $this->setParameter('additionalData', $value);
    }

    /**
     * Get the IVA amount.
     */
    public function getIvaAmount(): ?string
    {
        return $this->getParameter('ivaAmount');
    }

    /**
     * Set the IVA amount, for commerces under the digital services law.
     */
    public function setIvaAmount(string $value): self
    {
        return $this->setParameter('ivaAmount', $value);
    }

    /**
     * Check whether the payment only reserves the funds.
     */
    public function getPreauthorization(): bool
    {
        return (bool) $this->getParameter('preauthorization');
    }

    /**
     * Set whether the payment only reserves the funds, to be confirmed with completeAuthorize().
     */
    public function setPreauthorization(bool $value): self
    {
        return $this->setParameter('preauthorization', $value);
    }

    /**
     * Validate the payment parameters and build the operation fields common to every payment.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidRequestException
     */
    protected function getPaymentData(): array
    {
        $this->validate('amount', 'currency', 'transactionId');
        $this->validateShopProcessId();

        return array_filter([
            'shop_process_id' => (int) $this->getShopProcessId(),
            'amount' => $this->formatAmount(),
            'currency' => $this->getCurrency(),
            'additional_data' => $this->getAdditionalData() ?? $this->getDescription() ?? '',
            'description' => $this->getDescription() ?? '',
            'iva_amount' => $this->formatIvaAmount(),
            'preauthorization' => $this->getPreauthorization() ? 'S' : null,
            'billing' => $this->getBilling(),
            'extra_response_attributes' => $this->getExtraResponseAttributes(),
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * Format the IVA amount with two decimals, or return null when it is not set.
     *
     * @throws InvalidRequestException When it is not a non-negative number with at most two decimals
     */
    private function formatIvaAmount(): ?string
    {
        $ivaAmount = $this->getIvaAmount();

        if ($ivaAmount === null) {
            return null;
        }

        if (preg_match('/^\d{1,13}(\.\d{1,2})?$/D', $ivaAmount) !== 1) {
            throw new InvalidRequestException(
                'The ivaAmount parameter must be a non-negative number with at most two decimals'
            );
        }

        return number_format((float) $ivaAmount, 2, '.', '');
    }
}
