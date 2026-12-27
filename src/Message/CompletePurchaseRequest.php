<?php

namespace Omnipay\Bancard\Message;

class CompletePurchaseRequest extends AbstractRequest
{
    /**
     * Get the endpoint path.
     */
    protected function getEndpoint(): string
    {
        return '/vpos/api/0.3/single_buy/confirmations';
    }

    /**
     * Get the string whose MD5 hash signs the request.
     */
    protected function getTokenData(): string
    {
        return $this->getPrivateKey()
            . $this->getShopProcessId()
            . 'get_confirmation';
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

        $operation = [
            'token' => $this->generateToken(),
            'shop_process_id' => (int) $this->getShopProcessId(),
        ];

        if ($this->getExtraResponseAttributes() !== null) {
            $operation['extra_response_attributes'] = $this->getExtraResponseAttributes();
        }

        return [
            'public_key' => $this->getPublicKey(),
            'operation' => $operation,
        ];
    }

    /**
     * Send the request and wrap the transaction result.
     *
     * @param array<string, mixed> $data Request body
     *
     * @throws \Omnipay\Common\Exception\InvalidResponseException
     */
    public function sendData($data): FetchTransactionResponse
    {
        $responseData = $this->sendRequest('POST', $this->getEndpoint(), $data);

        return new FetchTransactionResponse($this, $responseData);
    }
}
