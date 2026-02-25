<?php

namespace Omnipay\Bancard\Message;

class DeleteCardRequest extends AbstractRequest
{
    protected function getEndpoint(): string
    {
        return '/vpos/api/0.3/users/' . $this->getUserId() . '/cards';
    }

    protected function getTokenData(): string
    {
        return $this->getPrivateKey()
            . 'delete_card'
            . $this->getUserId()
            . $this->getAliasToken();
    }

    public function getData(): array
    {
        $this->validate('userId', 'aliasToken');

        return [
            'public_key' => $this->getPublicKey(),
            'operation' => [
                'token' => $this->generateToken(),
                'alias_token' => $this->getAliasToken(),
            ],
        ];
    }

    public function sendData($data): Response
    {
        $responseData = $this->sendRequest('DELETE', $this->getEndpoint(), $data);

        return new Response($this, $responseData);
    }
}
