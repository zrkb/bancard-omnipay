<?php

namespace Omnipay\Bancard\Message;

class FetchTransactionResponse extends Response
{
    public function getTransactionReference(): ?string
    {
        return $this->getConfirmationData('response')
            ?? $this->getProcessId();
    }

    public function getTransactionId(): ?string
    {
        $shopProcessId = $this->getConfirmationData('shop_process_id');

        return $shopProcessId !== null ? (string) $shopProcessId : null;
    }

    public function getAuthorizationNumber(): ?string
    {
        return $this->getConfirmationData('authorization_number');
    }

    public function getTicketNumber(): ?string
    {
        return $this->getConfirmationData('ticket_number');
    }

    public function getResponseCode(): ?string
    {
        return $this->getConfirmationData('response_code');
    }

    public function getResponseDescription(): ?string
    {
        return $this->getConfirmationData('response_description');
    }

    public function getSecurityInformation(): ?array
    {
        $info = $this->getConfirmationData('security_information');

        return is_array($info) ? $info : null;
    }

    public function getAmount(): ?string
    {
        $amount = $this->getConfirmationData('amount');

        return $amount !== null ? (string) $amount : null;
    }

    protected function getConfirmationData(string $key): mixed
    {
        return $this->data['confirmation'][$key] ?? null;
    }
}
