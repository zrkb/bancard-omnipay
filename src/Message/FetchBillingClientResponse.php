<?php

namespace Omnipay\Bancard\Message;

/**
 * Electronic invoice data registered for a RUC.
 */
class FetchBillingClientResponse extends Response
{
    /**
     * Get the client's data (name, email...).
     *
     * @return array<string, mixed>|null
     */
    public function getClient(): ?array
    {
        $client = $this->data['client'] ?? null;

        return is_array($client) ? $client : null;
    }
}
