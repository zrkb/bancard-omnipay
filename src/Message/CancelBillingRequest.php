<?php

namespace Omnipay\Bancard\Message;

/**
 * Cancel a transaction's electronic invoice.
 */
class CancelBillingRequest extends AbstractRequest
{
    /**
     * Get the endpoint path.
     */
    protected function getEndpoint(): string
    {
        return '/vpos/api/0.3/billing/cancel';
    }

    /**
     * Get the text the request token is the MD5 hash of.
     */
    protected function getTokenData(): string
    {
        return $this->getPrivateKey()
            . $this->getShopProcessId()
            . 'billing_cancel';
    }

    /**
     * Validate the parameters and build the request body.
     *
     * The spec types this shop_process_id as text without a 15-digit limit.
     *
     * @return array<string, mixed>
     *
     * @throws \Omnipay\Common\Exception\InvalidRequestException
     */
    public function getData(): array
    {
        $this->validate('transactionId');
        $this->validateShopProcessId(19);

        return [
            'public_key' => $this->getPublicKey(),
            'operation' => [
                'token' => $this->generateToken(),
                'shop_process_id' => $this->getShopProcessId(),
            ],
        ];
    }

    /**
     * Send the request and wrap the result.
     *
     * @param array<string, mixed> $data Request body
     *
     * @throws \Omnipay\Common\Exception\InvalidResponseException
     */
    public function sendData($data): Response
    {
        $responseData = $this->sendRequest('POST', $this->getEndpoint(), $data);

        return new Response($this, $responseData);
    }
}
