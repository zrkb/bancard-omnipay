<?php

namespace Omnipay\Bancard;

/**
 * Forms bancard-checkout.js can mount. The value is the script's namespace: Bancard.{value}.createForm().
 */
enum CheckoutForm: string
{
    case Payment = 'Checkout';
    case Card = 'Cards';
    case Zimple = 'Zimple';
    case Preauthorization = 'Preauthorization';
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
            self::Preauthorization => '/checkout/preauthorization/new',
            self::ThreeDs => '/checkout/charge_3ds/new',
        };
    }
}
