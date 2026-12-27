<?php

namespace Omnipay\Bancard;

/**
 * Bancard vPOS URLs.
 */
final class Vpos
{
    public const LIVE_URL = 'https://vpos.infonet.com.py';

    public const TEST_URL = 'https://vpos.infonet.com.py:8888';

    /** Version of bancard-checkout.js. Bancard serves it on staging and production. */
    public const CHECKOUT_JS_VERSION = '4.0.0';

    /**
     * Get the base URL of an environment.
     */
    public static function baseUrl(bool $testMode): string
    {
        return $testMode ? self::TEST_URL : self::LIVE_URL;
    }

    /**
     * Get the URL of bancard-checkout.js, the script that mounts Bancard's forms.
     */
    public static function checkoutScriptUrl(bool $testMode): string
    {
        return self::baseUrl($testMode)
            . '/checkout/javascript/dist/bancard-checkout-' . self::CHECKOUT_JS_VERSION . '.js';
    }
}
