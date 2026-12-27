<?php

namespace Omnipay\Bancard\Message;

use Omnipay\Common\Exception\InvalidRequestException;

/**
 * Look up the electronic invoice data registered for a RUC.
 */
class FetchBillingClientRequest extends AbstractRequest
{
    /**
     * Get the client's RUC.
     */
    public function getClientRuc(): ?string
    {
        return $this->getParameter('clientRuc');
    }

    /**
     * Set the client's RUC (e.g. "123456-7").
     */
    public function setClientRuc(string $value): self
    {
        return $this->setParameter('clientRuc', $value);
    }

    /**
     * Get the endpoint path.
     */
    protected function getEndpoint(): string
    {
        return '/vpos/api/0.3/billing/client_info';
    }

    /**
     * Get the text the request token is the MD5 hash of.
     */
    protected function getTokenData(): string
    {
        return $this->getPrivateKey() . 'billing_client_info';
    }

    /**
     * Validate the parameters and build the request body.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidRequestException
     */
    public function getData(): array
    {
        $this->validate('clientRuc');

        if (strlen($this->getClientRuc()) > 32) {
            throw new InvalidRequestException('The clientRuc parameter must have at most 32 characters');
        }

        return [
            'public_key' => $this->getPublicKey(),
            'operation' => [
                'token' => $this->generateToken(),
                'client_ruc' => $this->getClientRuc(),
            ],
        ];
    }

    /**
     * Send the request and wrap the client's data.
     *
     * @param array<string, mixed> $data Request body
     *
     * @throws \Omnipay\Common\Exception\InvalidResponseException
     */
    public function sendData($data): FetchBillingClientResponse
    {
        $responseData = $this->sendRequest('POST', $this->getEndpoint(), $data);

        return new FetchBillingClientResponse($this, $responseData);
    }
}
