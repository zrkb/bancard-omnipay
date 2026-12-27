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

    /**
     * Get the customer's cell phone.
     */
    public function getUserCellPhone(): ?string
    {
        return $this->getParameter('userCellPhone');
    }

    /**
     * Set the customer's cell phone.
     */
    public function setUserCellPhone(string $value): self
    {
        return $this->setParameter('userCellPhone', $value);
    }

    /**
     * Get the customer's email address.
     */
    public function getUserMail(): ?string
    {
        return $this->getParameter('userMail');
    }

    /**
     * Set the customer's email address.
     */
    public function setUserMail(string $value): self
    {
        return $this->setParameter('userMail', $value);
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
        $this->validate('cardId', 'userId', 'userCellPhone', 'userMail');
        $this->validateInteger('cardId', 19);
        $this->validateInteger('userId', 19);

        return [
            'public_key' => $this->getPublicKey(),
            'operation' => [
                'token' => $this->generateToken(),
                'card_id' => (int) $this->getCardId(),
                'user_id' => $this->getUserId(),
                'user_cell_phone' => $this->getUserCellPhone(),
                'user_mail' => $this->getUserMail(),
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
