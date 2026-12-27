<?php

namespace Omnipay\Bancard\Message;

class PurchaseRequest extends AbstractRequest
{
    protected function getEndpoint(): string
    {
        return '/vpos/api/0.3/single_buy';
    }

    protected function getTokenData(): string
    {
        return $this->getPrivateKey()
            . $this->getShopProcessId()
            . $this->formatAmount()
            . $this->getCurrency();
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
        $this->validate('amount', 'currency', 'transactionId', 'returnUrl');
        $this->validateShopProcessId();

        return [
            'public_key' => $this->getPublicKey(),
            'operation' => [
                'token' => $this->generateToken(),
                'shop_process_id' => (int) $this->getShopProcessId(),
                'amount' => $this->formatAmount(),
                'currency' => $this->getCurrency(),
                'additional_data' => $this->getDescription() ?? '',
                'description' => $this->getDescription() ?? '',
                'return_url' => $this->getReturnUrl(),
                'cancel_url' => $this->getCancelUrl() ?? $this->getReturnUrl(),
            ],
        ];
    }

    public function sendData($data): PurchaseResponse
    {
        $responseData = $this->sendRequest('POST', $this->getEndpoint(), $data);

        return new PurchaseResponse($this, $responseData);
    }
}
