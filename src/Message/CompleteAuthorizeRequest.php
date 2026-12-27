<?php

namespace Omnipay\Bancard\Message;

class CompleteAuthorizeRequest extends AbstractRequest
{
    /**
     * Get the endpoint path.
     */
    protected function getEndpoint(): string
    {
        return '/vpos/api/0.3/preauthorizations/confirm';
    }

    /**
     * Get the string whose MD5 hash signs the request.
     */
    protected function getTokenData(): string
    {
        return $this->getPrivateKey()
            . $this->getShopProcessId()
            . 'pre-authorization-confirm';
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
        $this->validate('transactionId');
        $this->validateShopProcessId();

        return [
            'public_key' => $this->getPublicKey(),
            'operation' => [
                'token' => $this->generateToken(),
                'shop_process_id' => (int) $this->getShopProcessId(),
            ],
        ];
    }

    /**
     * Send the request and wrap the transaction result.
     *
     * @param array<string, mixed> $data Request body
     *
     * @throws \Omnipay\Common\Exception\InvalidResponseException
     */
    public function sendData($data): ConfirmationResponse
    {
        $responseData = $this->sendRequest('POST', $this->getEndpoint(), $data);

        return new ConfirmationResponse($this, $responseData);
    }
}
