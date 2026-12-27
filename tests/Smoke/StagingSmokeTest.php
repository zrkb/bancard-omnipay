<?php

namespace Omnipay\Bancard\Tests\Smoke;

use Omnipay\Bancard\Gateway;
use Omnipay\Common\Message\ResponseInterface;
use PHPUnit\Framework\TestCase;

/**
 * Real requests against Bancard staging.
 *
 * Not part of the default suite. Run with:
 *   BANCARD_STAGING_PUBLIC_KEY=... BANCARD_STAGING_PRIVATE_KEY=... vendor/bin/phpunit --testsuite smoke
 *
 * Optional variables: BANCARD_STAGING_USER_ID (list cards), BANCARD_STAGING_CARD_ID
 * (charge that user's card, then roll it back) and BANCARD_STAGING_DELETE_CARD_ID
 * (delete that user's card for good).
 */
class StagingSmokeTest extends TestCase
{
    private const RETURN_URL = 'https://example.com/bancard/return';

    private Gateway $gateway;

    /**
     * Create a staging gateway, or skip when the keys are missing.
     */
    protected function setUp(): void
    {
        $parameters = [
            'publicKey' => $this->requireEnv('BANCARD_STAGING_PUBLIC_KEY'),
            'privateKey' => $this->requireEnv('BANCARD_STAGING_PRIVATE_KEY'),
            'testMode' => true,
        ];

        $this->gateway = new Gateway();
        $this->gateway->initialize($parameters);
    }

    /**
     * A card payment, a preauthorization and a Zimple payment each return a form.
     *
     * @dataProvider paymentProvider
     *
     * @param array<string, mixed> $options
     */
    public function testPaymentReturnsForm(string $method, array $options): void
    {
        $response = $this->gateway->{$method}($options + $this->payment())->send();

        $this->assertTrue($response->isRedirect(), $this->describe($response));
    }

    /**
     * Gateway method and extra options.
     *
     * @return array<string, array{string, array<string, mixed>}>
     */
    public static function paymentProvider(): array
    {
        return [
            'card' => ['purchase', []],
            'preauthorization' => ['authorize', []],
            'zimple' => ['purchase', ['zimplePhone' => '0981000000']],
        ];
    }

    /**
     * A card registration returns a form.
     */
    public function testCreateCardReturnsForm(): void
    {
        $response = $this->gateway->createCard([
            'cardId' => $this->uniqueId(),
            'userId' => $this->env('BANCARD_STAGING_USER_ID') ?? $this->uniqueId(),
            'userCellPhone' => '0981000000',
            'userMail' => 'smoke@example.com',
            'returnUrl' => self::RETURN_URL,
        ])->send();

        $this->assertTrue($response->isRedirect(), $this->describe($response));
    }

    /**
     * The user's cards can be listed.
     */
    public function testListCards(): void
    {
        $response = $this->gateway->listCards(['userId' => $this->requireEnv('BANCARD_STAGING_USER_ID')])->send();

        $this->assertTrue($response->isSuccessful(), $this->describe($response));
    }

    /**
     * A stored card is charged, its payment details are read, and the charge is rolled back.
     */
    public function testChargeStoredCard(): void
    {
        $payment = $this->payment();
        $charge = $this->gateway->purchase($payment + [
            'userId' => $this->requireEnv('BANCARD_STAGING_USER_ID'),
            'cardId' => $this->requireEnv('BANCARD_STAGING_CARD_ID'),
        ])->send();

        $this->assertTrue($charge->isSuccessful(), $this->describe($charge));

        $transaction = $this->gateway->fetchTransaction([
            'transactionId' => $payment['transactionId'],
            'extraResponseAttributes' => ['confirmation.extra_attributes'],
        ])->send();
        $rollback = $this->gateway->void(['transactionId' => $payment['transactionId']])->send();

        $this->assertTrue($transaction->isSuccessful(), $this->describe($transaction));
        $this->assertSame($charge->getTransactionReference(), $transaction->getTransactionReference());
        $this->assertNotNull($transaction->getPaymentCardType(), $this->describe($transaction));
        $this->assertTrue($rollback->isSuccessful(), $this->describe($rollback));
    }

    /**
     * A deleted card is no longer listed.
     */
    public function testDeleteCard(): void
    {
        $userId = $this->requireEnv('BANCARD_STAGING_USER_ID');
        $cardId = $this->requireEnv('BANCARD_STAGING_DELETE_CARD_ID');

        $card = $this->gateway->listCards(['userId' => $userId])->send()->findCard($cardId);
        $this->assertNotNull($card, "User $userId has no card $cardId.");

        $response = $this->gateway->deleteCard(['userId' => $userId, 'aliasToken' => $card['alias_token']])->send();

        $this->assertTrue($response->isSuccessful(), $this->describe($response));
        $this->assertNull($this->gateway->listCards(['userId' => $userId])->send()->findCard($cardId));
    }

    /**
     * Get payment options. The amount varies because Bancard rejects the same card and amount within 5 minutes.
     *
     * @return array<string, string>
     */
    private function payment(): array
    {
        return [
            'amount' => random_int(1000, 9999) . '.00',
            'currency' => 'PYG',
            'transactionId' => $this->uniqueId(),
            'description' => 'Omnipay smoke test',
            'returnUrl' => self::RETURN_URL,
        ];
    }

    /**
     * Generate a unique 15-digit ID.
     */
    private function uniqueId(): string
    {
        return '1' . substr((string) (int) (microtime(true) * 1000), -11) . random_int(100, 999);
    }

    /**
     * Describe a response for a failure message.
     */
    private function describe(ResponseInterface $response): string
    {
        return "Bancard answered: {$response->getCode()} {$response->getMessage()}";
    }

    /**
     * Read a non-empty environment variable.
     */
    private function env(string $name): ?string
    {
        $value = getenv($name);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Read a required environment variable, or skip the test.
     */
    private function requireEnv(string $name): string
    {
        return $this->env($name) ?? $this->markTestSkipped("Set $name to run this test.");
    }
}
