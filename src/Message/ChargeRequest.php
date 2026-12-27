<?php

namespace Omnipay\Bancard\Message;

class ChargeRequest extends AbstractRequest
{
    protected function getEndpoint(): string
    {
        return '/vpos/api/0.3/charge';
    }

    protected function getTokenData(): string
    {
        return $this->getPrivateKey()
            . $this->getShopProcessId()
            . 'charge'
            . $this->formatAmount()
            . $this->getCurrency()
            . $this->getAliasToken();
    }

    /**
     * Validate the parameters and build the request body.
     *
     * Bancard rejects charges without a description, although its spec does not list it.
     *
     * @return array<string, mixed>
     *
     * @throws \Omnipay\Common\Exception\InvalidRequestException
     */
    public function getData(): array
    {
        $this->validate('amount', 'currency', 'transactionId', 'aliasToken', 'description');
        $this->validateShopProcessId();

        return [
            'public_key' => $this->getPublicKey(),
            'operation' => [
                'token' => $this->generateToken(),
                'shop_process_id' => (int) $this->getShopProcessId(),
                'amount' => $this->formatAmount(),
                'currency' => $this->getCurrency(),
                'additional_data' => $this->getDescription(),
                'description' => $this->getDescription(),
                'alias_token' => $this->getAliasToken(),
            ],
        ];
    }

    public function sendData($data): ChargeResponse
    {
        $responseData = $this->sendRequest('POST', $this->getEndpoint(), $data);

        return new ChargeResponse($this, $responseData);
    }
}
