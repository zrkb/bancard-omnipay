<?php

namespace Omnipay\Bancard\Message;

class FetchTransactionRequest extends CompletePurchaseRequest
{
    // Same endpoint and behavior as CompletePurchaseRequest.
    // Exists to map Omnipay's fetchTransaction() convention.
}
