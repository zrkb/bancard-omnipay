<?php

namespace Omnipay\Bancard\Message;

/**
 * Cards a user has registered.
 */
class ListCardsResponse extends Response
{
    /**
     * Get the cards, each with card_id, alias_token, card_masked_number, card_brand, card_type and expiration_date.
     *
     * @return list<array<string, mixed>>
     */
    public function getCards(): array
    {
        $cards = $this->data['cards'] ?? null;

        return is_array($cards) ? array_values(array_filter($cards, 'is_array')) : [];
    }

    /**
     * Find a card by the card ID it was registered with.
     *
     * @return array<string, mixed>|null
     */
    public function findCard(string $cardId): ?array
    {
        foreach ($this->getCards() as $card) {
            if ((string) ($card['card_id'] ?? '') === $cardId) {
                return $card;
            }
        }

        return null;
    }
}
