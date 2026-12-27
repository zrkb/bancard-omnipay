<?php

namespace Omnipay\Bancard\Message;

use Omnipay\Bancard\CheckoutForm;
use Omnipay\Common\Message\RedirectResponseInterface;

/**
 * Card registration the customer completes in Bancard's card form.
 */
class CreateCardResponse extends Response implements RedirectResponseInterface
{
    use RedirectsToCheckoutForm;

    /**
     * Never successful by itself: the customer still has to enter the card.
     */
    public function isSuccessful(): bool
    {
        return false;
    }

    /**
     * Get the form that completes this response.
     */
    public function getCheckoutForm(): CheckoutForm
    {
        return CheckoutForm::Card;
    }
}
