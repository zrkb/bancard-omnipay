<?php

namespace Omnipay\Bancard\Message;

use Omnipay\Bancard\CheckoutForm;
use Omnipay\Bancard\Vpos;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Redirect support for responses the customer completes in a Bancard form.
 *
 * Bancard's forms run in an iframe and message the page around it, where
 * bancard-checkout.js sends the customer to the return URL. redirect()
 * therefore renders a page that mounts the form, instead of sending the
 * customer to the form's own URL, which could not bring them back.
 */
trait RedirectsToCheckoutForm
{
    /**
     * Get the form that completes this response.
     */
    abstract public function getCheckoutForm(): CheckoutForm;

    /**
     * Check whether the customer must complete a form.
     */
    public function isRedirect(): bool
    {
        return $this->hasSuccessStatus() && $this->getProcessId() !== null;
    }

    /**
     * Get the URL of the form, as loaded in the iframe.
     */
    public function getRedirectUrl(): ?string
    {
        if (! $this->isRedirect()) {
            return null;
        }

        return $this->getVposUrl() . $this->getCheckoutForm()->path()
            . '?process_id=' . rawurlencode($this->getProcessId());
    }

    /**
     * Get the redirect method.
     */
    public function getRedirectMethod(): string
    {
        return 'GET';
    }

    /**
     * Get the data identifying the form's process.
     *
     * @return array{process_id: string|null}
     */
    public function getRedirectData(): array
    {
        return [
            'process_id' => $this->getProcessId(),
        ];
    }

    /**
     * Get the URL of the script that mounts the form.
     */
    public function getCheckoutScriptUrl(): string
    {
        return Vpos::checkoutScriptUrl((bool) $this->getRequest()->getTestMode());
    }

    /**
     * Get a page that mounts the form. redirect() sends it to the customer.
     *
     * @throws \Omnipay\Common\Exception\RuntimeException When there is no form to complete
     */
    public function getRedirectResponse(): HttpResponse
    {
        $this->validateRedirect();

        $scriptUrl = htmlspecialchars($this->getCheckoutScriptUrl(), ENT_QUOTES, 'UTF-8');
        $form = $this->getCheckoutForm()->value;
        $processId = json_encode(
            $this->getProcessId(),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
        );

        return new HttpResponse(<<<HTML
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1">
                <title>Bancard</title>
            </head>
            <body>
                <div id="bancard-checkout"></div>
                <script src="{$scriptUrl}"></script>
                <script>Bancard.{$form}.createForm("bancard-checkout", {$processId}, {});</script>
            </body>
            </html>
            HTML);
    }

    /**
     * Get the base URL of the environment the request was sent to.
     */
    protected function getVposUrl(): string
    {
        return Vpos::baseUrl((bool) $this->getRequest()->getTestMode());
    }
}
