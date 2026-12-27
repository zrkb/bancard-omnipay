<?php

namespace Omnipay\Bancard\Message;

use Omnipay\Common\Exception\InvalidRequestException;

/**
 * Charge a stored card by alias token.
 */
class ChargeRequest extends AbstractPaymentRequest
{
    /** Response attribute holding the process ID of a charge that needs 3DS authentication. */
    protected const THREE_DS_ATTRIBUTE = 'confirmation.process_id';

    /**
     * Get the number of installments.
     */
    public function getNumberOfPayments(): int
    {
        return $this->getParameter('numberOfPayments') ?? 1;
    }

    /**
     * Set the number of installments. Debit cards only accept 1, the default.
     */
    public function setNumberOfPayments(int $value): self
    {
        return $this->setParameter('numberOfPayments', $value);
    }

    /**
     * Get the endpoint path.
     */
    protected function getEndpoint(): string
    {
        return '/vpos/api/0.3/charge';
    }

    /**
     * Get the text the request token is the MD5 hash of.
     */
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
     * @return array<string, mixed>
     *
     * @throws InvalidRequestException
     */
    public function getData(): array
    {
        $this->validate('aliasToken');

        return $this->signData($this->getChargeData());
    }

    /**
     * Send the request and wrap the transaction result.
     *
     * @param array<string, mixed> $data Request body
     *
     * @throws \Omnipay\Common\Exception\InvalidResponseException
     */
    public function sendData($data): ChargeResponse
    {
        $responseData = $this->sendRequest('POST', $this->getEndpoint(), $data);

        return new ChargeResponse($this, $responseData);
    }

    /**
     * Validate the charge parameters and build the request body, without the alias token and signature.
     *
     * Bancard rejects charges without a description, although its spec does not list it.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidRequestException
     */
    protected function getChargeData(): array
    {
        $this->validate('description');

        if ($this->getNumberOfPayments() < 1) {
            throw new InvalidRequestException('The numberOfPayments parameter must be at least 1');
        }

        $operation = array_merge($this->getPaymentData(), [
            'number_of_payments' => $this->getNumberOfPayments(),
            'extra_response_attributes' => array_values(array_unique([
                self::THREE_DS_ATTRIBUTE,
                ...($this->getExtraResponseAttributes() ?? []),
            ])),
        ]);

        if ($this->getReturnUrl() !== null) {
            $operation['return_url'] = $this->getReturnUrl();
        }

        return [
            'public_key' => $this->getPublicKey(),
            'operation' => $operation,
        ];
    }

    /**
     * Add the alias token and signature to a request body.
     *
     * @param array<string, mixed> $data Request body
     * @return array<string, mixed>
     */
    protected function signData(array $data): array
    {
        $data['operation']['alias_token'] = $this->getAliasToken();
        $data['operation']['token'] = $this->generateToken();

        return $data;
    }
}
