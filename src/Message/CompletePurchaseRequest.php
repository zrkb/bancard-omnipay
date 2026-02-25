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

    public function getData(): array
    {
        $this->validate('transactionId');

        return [
            'public_key' => $this->getPublicKey(),
            'operation' => [
                'token' => $this->generateToken(),
                'shop_process_id' => (int) $this->getShopProcessId(),
            ],
        ];
    }

    public function sendData($data): FetchTransactionResponse
    {
        $responseData = $this->sendRequest('POST', $this->getEndpoint(), $data);

        return new FetchTransactionResponse($this, $responseData);
    }
}
