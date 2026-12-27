<?php

namespace Omnipay\Bancard\Tests\Smoke;

use GuzzleHttp\Client;
use Omnipay\Bancard\Gateway;
use Omnipay\Common\Message\RedirectResponseInterface;
use Omnipay\Common\Message\ResponseInterface;
use PHPUnit\Framework\TestCase;

/**
 * Real requests against Bancard staging.
 *
 * Not part of the default suite. Run with:
 *   BANCARD_STAGING_PUBLIC_KEY=... BANCARD_STAGING_PRIVATE_KEY=... vendor/bin/phpunit --testsuite smoke
 *
 * Optional variables: BANCARD_STAGING_USER_ID (list cards), BANCARD_STAGING_CARD_ID
 * (charge that user's card, then roll it back), BANCARD_STAGING_ZIMPLE_PHONE (start
 * a payment for that wallet) and BANCARD_STAGING_DELETE_CARD_ID (delete that user's
 * card for good).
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
     * The customer can open the page of a card payment and of a preauthorization.
     *
     * @dataProvider paymentProvider
     */
    public function testPaymentPageOpens(string $method): void
    {
        $this->assertRedirectOpens($this->gateway->{$method}($this->payment())->send());
    }

    /**
     * Gateway methods that start a payment.
     *
     * @return array<string, array{string}>
     */
    public static function paymentProvider(): array
    {
        return [
            'card' => ['purchase'],
            'preauthorization' => ['authorize'],
        ];
    }

    /**
     * The customer can open the page of a Zimple payment.
     */
    public function testZimplePageOpens(): void
    {
        $phone = $this->requireEnv('BANCARD_STAGING_ZIMPLE_PHONE');

        $this->assertRedirectOpens($this->gateway->purchase(['zimplePhone' => $phone] + $this->payment())->send());
    }

    /**
     * The customer can open the card registration form.
     */
    public function testCreateCardPageOpens(): void
    {
        $response = $this->gateway->createCard([
            'cardId' => $this->uniqueId(),
            'userId' => $this->env('BANCARD_STAGING_USER_ID') ?? $this->uniqueId(),
            'userCellPhone' => '0981000000',
            'userMail' => 'smoke@example.com',
            'returnUrl' => self::RETURN_URL,
        ])->send();

        $this->assertRedirectOpens($response);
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
     * Assert that a response redirects to a page Bancard serves for its process ID.
     */
    private function assertRedirectOpens(RedirectResponseInterface $response): void
    {
        $this->assertTrue($response->isRedirect(), $this->describe($response));

        $page = (new Client(['http_errors' => false, 'timeout' => 30]))->get($response->getRedirectUrl());

        $this->assertSame(200, $page->getStatusCode(), 'Bancard does not serve ' . strtok($response->getRedirectUrl(), '?'));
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
