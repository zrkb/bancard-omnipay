<?php

namespace Omnipay\Bancard\Message;

/**
 * List the cards a user has registered.
 */
class ListCardsRequest extends AbstractRequest
{
    /**
     * Get the endpoint path, with the user ID URL-encoded so it cannot alter the path.
     */
    protected function getEndpoint(): string
    {
        return '/vpos/api/0.3/users/' . rawurlencode((string) $this->getUserId()) . '/cards';
    }

    /**
     * Get the text the request token is the MD5 hash of.
     */
    protected function getTokenData(): string
    {
        return $this->getPrivateKey()
            . $this->getUserId()
            . 'request_user_cards';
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
        $this->validate('userId');
        $this->validateInteger('userId', 19);

        $operation = [
            'token' => $this->generateToken(),
            'user_id' => $this->getUserId(),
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
     * Send the request and wrap the cards.
     *
     * @param array<string, mixed> $data Request body
     *
     * @throws \Omnipay\Common\Exception\InvalidResponseException
     */
    public function sendData($data): ListCardsResponse
    {
        $responseData = $this->sendRequest('POST', $this->getEndpoint(), $data);

        return new ListCardsResponse($this, $responseData);
    }
}
