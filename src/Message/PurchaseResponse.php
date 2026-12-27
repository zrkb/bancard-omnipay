<?php

namespace Omnipay\Bancard\Message;

use Omnipay\Bancard\CheckoutForm;
use Omnipay\Common\Message\RedirectResponseInterface;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Payment the customer completes on Bancard's payment page or in one of its forms.
 */
class PurchaseResponse extends Response implements RedirectResponseInterface
{
    use RedirectsToCheckoutForm {
        getRedirectUrl as private getFormUrl;
        getRedirectResponse as private getFormResponse;
    }

    /** Page for full-page card payments. */
    private const PAYMENT_PAGE = '/payment/single_buy';

    /**
     * Never successful by itself: the customer still has to pay.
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
        return $this->getRequest()->getCheckoutForm();
    }

    /**
     * Get the URL of the payment page, or of the form for Zimple and preauthorizations.
     */
    public function getRedirectUrl(): ?string
    {
        if (! $this->isRedirect() || ! $this->hasPaymentPage()) {
            return $this->getFormUrl();
        }

        return $this->getVposUrl() . self::PAYMENT_PAGE . '?process_id=' . rawurlencode($this->getProcessId());
    }

    /**
     * Get a redirect to the payment page, or a page that mounts the form for Zimple and preauthorizations.
     *
     * @throws \Omnipay\Common\Exception\RuntimeException When there is nothing to pay
     */
    public function getRedirectResponse(): HttpResponse
    {
        return $this->hasPaymentPage() ? parent::getRedirectResponse() : $this->getFormResponse();
    }

    /**
     * Check whether the payment can be completed on the full-page payment page.
     *
     * Preauthorizations use the form, which hides the payment methods that cannot reserve funds.
     */
    private function hasPaymentPage(): bool
    {
        return $this->getCheckoutForm() === CheckoutForm::Payment && ! $this->getRequest()->getPreauthorization();
    }
}
