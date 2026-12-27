<?php

namespace Omnipay\Bancard\Message;

/**
 * Charge a stored card by user and card ID.
 *
 * Alias tokens are single-use and expire within minutes, so they cannot be
 * stored for later charges. This request lists the user's cards to get a
 * fresh one, then charges it.
 */
class ChargeCardRequest extends ChargeRequest
{
    /** Error code of a charge not sent because the user has no such card. */
    public const CARD_NOT_FOUND = 'CardNotFoundError';

    /**
     * Validate the parameters and build the request body, without the alias token and signature.
     *
     * @return array<string, mixed>
     *
     * @throws \Omnipay\Common\Exception\InvalidRequestException
     */
    public function getData(): array
    {
        $this->validate('userId', 'cardId');
        $this->validateInteger('userId', 19);
        $this->validateInteger('cardId', 19);

        return $this->getChargeData();
    }

    /**
     * Get a fresh alias token, then sign and send the charge.
     *
     * When the cards cannot be listed or the card is not registered, nothing
     * is charged and the response holds the error.
     *
     * @param array<string, mixed> $data Request body
     *
     * @throws \Omnipay\Common\Exception\InvalidResponseException
     */
    public function sendData($data): ChargeResponse
    {
        $cards = $this->listCards();

        if (! $cards->isSuccessful()) {
            return new ChargeResponse($this, $cards->getData());
        }

        $aliasToken = $cards->findCard($this->getCardId())['alias_token'] ?? null;

        if (! is_string($aliasToken) || $aliasToken === '') {
            return new ChargeResponse($this, [
                'status' => 'error',
                'messages' => [[
                    'key' => self::CARD_NOT_FOUND,
                    'level' => 'error',
                    'dsc' => "User {$this->getUserId()} has no registered card {$this->getCardId()}.",
                ]],
            ]);
        }

        $this->setAliasToken($aliasToken);

        return parent::sendData($this->signData($data));
    }

    /**
     * List the user's cards.
     */
    private function listCards(): ListCardsResponse
    {
        $request = new ListCardsRequest($this->httpClient, $this->httpRequest);
        $request->initialize([
            'publicKey' => $this->getPublicKey(),
            'privateKey' => $this->getPrivateKey(),
            'testMode' => $this->getTestMode(),
            'userId' => $this->getUserId(),
        ]);

        return $request->sendData($request->getData());
    }
}
