<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\Message\Notification;
use Omnipay\Bancard\Tests\TestCase;
use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Exception\InvalidResponseException;
use Omnipay\Common\Message\NotificationInterface;
use Symfony\Component\HttpFoundation\Request as HttpRequest;

class NotificationTest extends TestCase
{
    private const PRIVATE_KEY = 'test_private_key';

    /**
     * Build an operation like the one in Bancard's spec, signed with the test private key.
     *
     * @param array<string, mixed> $overrides Fields to replace before signing
     * @return array<string, mixed>
     */
    private function operation(array $overrides = [], string $signedAmount = '10100.00'): array
    {
        $operation = array_merge([
            'shop_process_id' => '12313',
            'response' => 'S',
            'amount' => '10100.00',
            'currency' => 'PYG',
            'authorization_number' => '123456',
            'ticket_number' => '123456789123456',
            'iva_amount' => '1100.0',
            'iva_ticket_number' => '2117960079',
            'response_code' => '00',
            'response_description' => 'Transaccion aprobada',
            'security_information' => ['card_source' => 'I', 'risk_index' => '0'],
        ], $overrides);

        return $operation + [
            'token' => md5(self::PRIVATE_KEY . $operation['shop_process_id'] . 'confirm' . $signedAmount . $operation['currency']),
        ];
    }

    /**
     * Create a notification from a request body.
     */
    private function notification(string $body, string $privateKey = self::PRIVATE_KEY): Notification
    {
        return new Notification(HttpRequest::create('/', 'POST', content: $body), $privateKey);
    }

    /**
     * Create a notification from an operation.
     *
     * @param array<string, mixed> $operation
     */
    private function notificationFor(array $operation): Notification
    {
        return $this->notification((string) json_encode(['operation' => $operation]));
    }

    /**
     * An approved notification is completed and exposes the transaction.
     */
    public function testApproved(): void
    {
        $notification = $this->notificationFor($this->operation());

        $this->assertInstanceOf(NotificationInterface::class, $notification);
        $this->assertSame(NotificationInterface::STATUS_COMPLETED, $notification->getTransactionStatus());
        $this->assertTrue($notification->isApproved());
        $this->assertSame('12313', $notification->getTransactionId());
        $this->assertSame('123456789123456', $notification->getTransactionReference());
        $this->assertSame('123456', $notification->getAuthorizationNumber());
        $this->assertSame('Transaccion aprobada', $notification->getMessage());
        $this->assertSame('10100.00', $notification->getAmount());
        $this->assertSame('PYG', $notification->getCurrency());
        $this->assertSame('1100.0', $notification->getIvaAmount());
        $this->assertSame('2117960079', $notification->getIvaTicketNumber());
        $this->assertSame('I', $notification->getSecurityInformation()['card_source']);
        $this->assertSame('S', $notification->getData()['response']);
        $this->assertNull($notification->getInvoiceNumber());
        $this->assertNull($notification->getCdc());
    }

    /**
     * A declined notification is failed, even though Bancard sends response "S".
     */
    public function testDeclined(): void
    {
        $notification = $this->notificationFor($this->operation([
            'response_code' => '51',
            'response_description' => 'Fondos insuficientes',
            'authorization_number' => null,
        ]));

        $this->assertSame(NotificationInterface::STATUS_FAILED, $notification->getTransactionStatus());
        $this->assertSame('Fondos insuficientes', $notification->getMessage());
        $this->assertNull($notification->getAuthorizationNumber());
    }

    /**
     * The token is checked against the amount with two decimals, however it was sent.
     *
     * @dataProvider equivalentAmountProvider
     */
    public function testAmountIsNormalizedBeforeCheckingTheToken(mixed $amount): void
    {
        $notification = $this->notificationFor($this->operation(['amount' => $amount], '10100.00'));

        $this->assertSame(NotificationInterface::STATUS_COMPLETED, $notification->getTransactionStatus());
    }

    /**
     * Ways to write 10100.00.
     *
     * @return array<string, array{mixed}>
     */
    public static function equivalentAmountProvider(): array
    {
        return [
            'one decimal' => ['10100.0'],
            'no decimals' => ['10100'],
            'integer' => [10100],
            'float' => [10100.0],
        ];
    }

    /**
     * Changing a signed field, or signing with another key, is rejected by every getter.
     *
     * @dataProvider forgedOperationProvider
     *
     * @param array<string, mixed> $forged Fields replaced after signing
     */
    public function testForgedNotificationIsRejected(array $forged): void
    {
        $notification = $this->notificationFor(array_merge($this->operation(), $forged));

        foreach (['getData', 'getTransactionStatus', 'getTransactionId', 'getTransactionReference', 'getMessage'] as $getter) {
            try {
                $notification->{$getter}();
            } catch (InvalidResponseException $e) {
                $this->assertSame('Invalid notification: the token does not match', $e->getMessage());
                continue;
            }

            $this->fail("$getter() returned data from a forged notification.");
        }
    }

    /**
     * Fields an attacker could change.
     *
     * @return array<string, array{array<string, mixed>}>
     */
    public static function forgedOperationProvider(): array
    {
        return [
            'transaction ID' => [['shop_process_id' => '99999']],
            'amount' => [['amount' => '1.00']],
            'currency' => [['currency' => 'USD']],
            'token' => [['token' => md5('another_key' . '12313' . 'confirm' . '10100.00' . 'PYG')]],
            'empty token' => [['token' => '']],
        ];
    }

    /**
     * Malformed bodies are rejected without PHP errors.
     *
     * @dataProvider malformedBodyProvider
     */
    public function testMalformedBodyIsRejected(string $body): void
    {
        $this->expectException(InvalidResponseException::class);

        $this->notification($body)->getTransactionStatus();
    }

    /**
     * Bodies that are not a signed operation.
     *
     * @return array<string, array{string}>
     */
    public static function malformedBodyProvider(): array
    {
        return [
            'empty' => [''],
            'not JSON' => ['<html></html>'],
            'JSON text' => ['"operation"'],
            'no operation' => ['{"status":"success"}'],
            'operation is text' => ['{"operation":"x"}'],
            'empty operation' => ['{"operation":{}}'],
            'token is an array' => ['{"operation":{"token":["x"],"shop_process_id":"1","amount":"1.00","currency":"PYG"}}'],
            'token is true' => ['{"operation":{"token":true,"shop_process_id":"1","amount":"1.00","currency":"PYG"}}'],
            'amount is text' => ['{"operation":{"token":"x","shop_process_id":"1","amount":"abc","currency":"PYG"}}'],
            'transaction ID is an array' => ['{"operation":{"token":"x","shop_process_id":[],"amount":"1.00","currency":"PYG"}}'],
        ];
    }

    /**
     * Without a private key anyone could sign a notification, so none is accepted.
     */
    public function testPrivateKeyIsRequired(): void
    {
        $operation = ['shop_process_id' => '1', 'amount' => '1.00', 'currency' => 'PYG', 'response_code' => '00'];
        $operation['token'] = md5('1' . 'confirm' . '1.00' . 'PYG');

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('The privateKey parameter is required');

        $this->notification((string) json_encode(['operation' => $operation]), '')->getTransactionStatus();
    }

    /**
     * The electronic invoice's number and control code are read from billing_response.
     *
     * @dataProvider cdcKeyProvider
     */
    public function testBillingResponse(string $cdcKey): void
    {
        $notification = $this->notificationFor($this->operation([
            'billing_response' => [
                'status' => 'success',
                'data' => ['invoice_number' => '001-001-0002563', $cdcKey => '0180000000000000000000000000000000000000000'],
            ],
        ]));

        $this->assertSame('success', $notification->getBillingResponse()['status']);
        $this->assertSame('001-001-0002563', $notification->getInvoiceNumber());
        $this->assertSame('0180000000000000000000000000000000000000000', $notification->getCdc());
    }

    /**
     * Spellings of the CDC key; the spec's example has a trailing space.
     *
     * @return array<string, array{string}>
     */
    public static function cdcKeyProvider(): array
    {
        return [
            'field table' => ['cdc'],
            'example' => ['cdc '],
        ];
    }
}
