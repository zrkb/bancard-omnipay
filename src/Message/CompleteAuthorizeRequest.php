<?php

namespace Omnipay\Bancard\Message;

class CompleteAuthorizeRequest extends AbstractRequest
{
    protected function getEndpoint(): string
    {
        return '/vpos/api/0.3/preauthorizations/confirm';
    }

    protected function getTokenData(): string
    {
        return $this->getPrivateKey()
            . $this->getShopProcessId()
            . 'pre-authorization-confirm';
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

    public function sendData($data): Response
    {
        $responseData = $this->sendRequest('POST', $this->getEndpoint(), $data);

        return new Response($this, $responseData);
    }
}
