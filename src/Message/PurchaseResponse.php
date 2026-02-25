<?php

namespace Omnipay\Bancard\Message;

use Omnipay\Common\Message\RedirectResponseInterface;

class PurchaseResponse extends Response implements RedirectResponseInterface
{
    protected string $liveRedirectUrl = 'https://vpos.infonet.com.py/payment/single_buy';
    protected string $testRedirectUrl = 'https://vpos.infonet.com.py:8888/payment/single_buy';

    public function isSuccessful(): bool
    {
        // A purchase response is never "successful" in the final sense.
        // It requires a redirect to Bancard's payment page.
        return false;
    }

    public function isRedirect(): bool
    {
        return isset($this->data['status']) && $this->data['status'] === 'success'
            && $this->getProcessId() !== null;
    }

    public function getRedirectUrl(): ?string
    {
        if (! $this->isRedirect()) {
            return null;
        }

        $baseUrl = $this->getRequest()->getTestMode()
            ? $this->testRedirectUrl
            : $this->liveRedirectUrl;

        return $baseUrl . '?process_id=' . $this->getProcessId();
    }

    public function getRedirectMethod(): string
    {
        return 'GET';
    }

    public function getRedirectData(): array
    {
        return [
            'process_id' => $this->getProcessId(),
        ];
    }
}
