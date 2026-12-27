<?php

namespace Omnipay\Bancard\Message;

use Omnipay\Bancard\CheckoutForm;
use Omnipay\Common\Message\RedirectResponseInterface;

/**
 * Result of charging a stored card.
 *
 * When the card needs 3DS authentication, isRedirect() is true and the
 * customer completes the charge in Bancard's 3DS form.
 */
class ChargeResponse extends ConfirmationResponse implements RedirectResponseInterface
{
    use RedirectsToCheckoutForm;

    /**
     * Check whether the card needs 3DS authentication to complete the charge.
     *
     * A response code means the charge already has a result.
     */
    public function isRedirect(): bool
    {
        return $this->hasSuccessStatus()
            && $this->getResponseCode() === null
            && $this->getProcessId() !== null;
    }

    /**
     * Get the process ID of the 3DS form, or null when no authentication is needed.
     */
    public function getProcessId(): ?string
    {
        // Bancard's staging uses the first shape; the spec's 3DS example shows the second.
        $processId = $this->getConfirmationData('process_id') ?? $this->data['operation']['process_id'] ?? null;

        return is_string($processId) && $processId !== '' ? $processId : null;
    }

    /**
     * Get the form that completes this response.
     */
    public function getCheckoutForm(): CheckoutForm
    {
        return CheckoutForm::ThreeDs;
    }
}
