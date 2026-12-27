<?php

namespace Omnipay\Bancard\Message;

class CreateCardRequest extends AbstractRequest
{
    /**
     * Get the endpoint path.
     */
    protected function getEndpoint(): string
    {
        return '/vpos/api/0.3/cards/new';
    }

    /**
     * Get the string whose MD5 hash signs the request.
     */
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

        $operation = [
            'token' => $this->generateToken(),
            'card_id' => (int) $this->getCardId(),
            'user_id' => $this->getUserId(),
            'user_cell_phone' => $this->getUserCellPhone(),
            'user_mail' => $this->getUserMail(),
            'return_url' => $this->getReturnUrl() ?? '',
        ];

        if ($this->getBilling() !== null) {
            $operation['billing'] = $this->getBilling();
        }

        return [
            'public_key' => $this->getPublicKey(),
            'operation' => $operation,
        ];
    }

    /**
     * Send the request and wrap the card form to complete.
     *
     * @param array<string, mixed> $data Request body
     *
     * @throws \Omnipay\Common\Exception\InvalidResponseException
     */
    public function sendData($data): CreateCardResponse
    {
        $responseData = $this->sendRequest('POST', $this->getEndpoint(), $data);

        return new CreateCardResponse($this, $responseData);
    }
}
