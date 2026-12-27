<?php

namespace Omnipay\Bancard\Message;

class CompletePurchaseRequest extends AbstractRequest
{
    protected function getEndpoint(): string
    {
        return '/vpos/api/0.3/single_buy/confirmations';
    }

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

    public function sendData($data): FetchTransactionResponse
    {
        $responseData = $this->sendRequest('POST', $this->getEndpoint(), $data);

        return new FetchTransactionResponse($this, $responseData);
    }
}
