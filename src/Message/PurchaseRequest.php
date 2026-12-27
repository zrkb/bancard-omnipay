<?php

namespace Omnipay\Bancard\Message;

use Omnipay\Bancard\CheckoutForm;

/**
 * Start a payment the customer completes in one of Bancard's forms.
 */
class PurchaseRequest extends AbstractPaymentRequest
{
    /**
     * Get the phone number of the Zimple wallet to charge.
     */
    public function getZimplePhone(): ?string
    {
        return $this->getParameter('zimplePhone');
    }

    /**
     * Set the phone number of the Zimple wallet to charge, which makes this a Zimple payment.
     */
    public function setZimplePhone(string $value): self
    {
        return $this->setParameter('zimplePhone', $value);
    }

    /**
     * Get the form the customer completes the payment in.
     */
    public function getCheckoutForm(): CheckoutForm
    {
        return match (true) {
            $this->getZimplePhone() !== null => CheckoutForm::Zimple,
            $this->getPreauthorization() => CheckoutForm::Preauthorization,
            default => CheckoutForm::Payment,
        };
    }

    /**
     * Get the endpoint path.
     */
    protected function getEndpoint(): string
    {
        return '/vpos/api/0.3/single_buy';
    }

    /**
     * Get the text the request token is the MD5 hash of.
     */
    protected function getTokenData(): string
    {
        return $this->getPrivateKey()
            . $this->getShopProcessId()
            . $this->formatAmount()
            . $this->getCurrency();
    }

    /**
     * Validate the parameters and build the request body.
     *
     * @return array<string, mixed>
     *
     * @throws \Omnipay\Common\Exception\InvalidRequestException
     */
    public function getData(): array
    {
        $this->validate('returnUrl');

        $operation = array_merge($this->getPaymentData(), [
            'token' => $this->generateToken(),
            'return_url' => $this->getReturnUrl(),
            'cancel_url' => $this->getCancelUrl() ?? $this->getReturnUrl(),
        ]);

        if ($this->getZimplePhone() !== null) {
            $this->validate('zimplePhone');

            // Bancard reads the wallet's phone number from additional_data.
            $operation['zimple'] = 'S';
            $operation['additional_data'] = $this->getZimplePhone();
        }

        return [
            'public_key' => $this->getPublicKey(),
            'operation' => $operation,
        ];
    }

    /**
     * Send the request and wrap the form to complete.
     *
     * @param array<string, mixed> $data Request body
     *
     * @throws \Omnipay\Common\Exception\InvalidResponseException
     */
    public function sendData($data): PurchaseResponse
    {
        $responseData = $this->sendRequest('POST', $this->getEndpoint(), $data);

        return new PurchaseResponse($this, $responseData);
    }
}
