<?php

namespace Omnipay\Bancard\Message;

class DeleteCardRequest extends AbstractRequest
{
    /**
     * Get the endpoint path, with the user ID URL-encoded so it cannot alter the path.
     */
    protected function getEndpoint(): string
    {
        return '/vpos/api/0.3/users/' . rawurlencode((string) $this->getUserId()) . '/cards';
    }

    /**
     * Get the string whose MD5 hash signs the request.
     */
    protected function getTokenData(): string
    {
        return $this->getPrivateKey()
            . 'delete_card'
            . $this->getUserId()
            . $this->getAliasToken();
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
        $this->validate('userId', 'aliasToken');
        $this->validateInteger('userId', 19);

        return [
            'public_key' => $this->getPublicKey(),
            'operation' => [
                'token' => $this->generateToken(),
                'alias_token' => $this->getAliasToken(),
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
        $responseData = $this->sendRequest('DELETE', $this->getEndpoint(), $data);

        return new Response($this, $responseData);
    }
}
