<?php

namespace Omnipay\Bancard\Message;

/**
 * Result of querying a transaction's confirmation.
 */
class FetchTransactionResponse extends ConfirmationResponse
{
    /**
     * Get the transaction amount as sent by Bancard (e.g. "150000.00").
     */
    public function getAmount(): ?string
    {
        $amount = $this->getConfirmationData('amount');

        return $amount !== null ? (string) $amount : null;
    }
}
