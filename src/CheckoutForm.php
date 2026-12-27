<?php

namespace Omnipay\Bancard;

/**
 * Forms bancard-checkout.js can mount. The value is the script's namespace: Bancard.{value}.createForm().
 *
 * The script also has a Preauthorization form, but Bancard answers 404 there for
 * preauthorizations started with single_buy. Those open in the Payment form.
 */
enum CheckoutForm: string
{
    case Payment = 'Checkout';
    case Card = 'Cards';
    case Zimple = 'Zimple';
    case ThreeDs = 'Charge3DS';

    /**
     * Get the path of the page the script loads in its iframe.
     */
    public function path(): string
    {
        return match ($this) {
            self::Payment => '/checkout/new',
            self::Card => '/checkout/register_card/new',
            self::Zimple => '/checkout/zimple/new',
            self::ThreeDs => '/checkout/charge_3ds/new',
        };
    }
}
