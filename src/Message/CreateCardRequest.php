<?php

namespace Omnipay\Bancard\Message;

class CreateCardRequest extends AbstractRequest
{
    protected function getEndpoint(): string
    {
        return '/vpos/api/0.3/cards/new';
    }

    protected function getTokenData(): string
    {
        return $this->getPrivateKey()
            . $this->getCardId()
            . $this->getUserId()
            . 'request_new_card';
    }

    public function getData(): array
    {
        $this->validate('cardId', 'userId');

        return [
            'public_key' => $this->getPublicKey(),
            'operation' => [
                'token' => $this->generateToken(),
                'card_id' => (int) $this->getCardId(),
                'user_id' => $this->getUserId(),
                'user_cell_phone' => $this->getParameter('userCellPhone') ?? '',
                'user_mail' => $this->getParameter('userMail') ?? '',
                'return_url' => $this->getReturnUrl() ?? '',
            ],
        ];
    }

    public function sendData($data): PurchaseResponse
    {
        $responseData = $this->sendRequest('POST', $this->getEndpoint(), $data);

        return new PurchaseResponse($this, $responseData);
    }
}
