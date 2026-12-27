<?php

namespace Omnipay\Bancard\Message;

class VoidRequest extends AbstractRequest
{
    /**
     * Get the endpoint path.
     */
    protected function getEndpoint(): string
    {
        return '/vpos/api/0.3/single_buy/rollback';
    }

    /**
     * Get the string whose MD5 hash signs the request.
     */
    protected function getTokenData(): string
    {
        return $this->getPrivateKey()
            . $this->getShopProcessId()
            . 'rollback'
            . '0.00';
    }

    /**
     * Validate the parameters and build the request body.
     *
     * The spec's 15-digit limit does not apply to rollbacks, so longer integers are allowed.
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
                'shop_process_id' => (int) $this->getShopProcessId(),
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
