<?php

namespace Omnipay\Bancard\Tests\Message;

use Omnipay\Bancard\Message\CancelBillingRequest;
use Omnipay\Bancard\Message\FetchBillingClientRequest;
use Omnipay\Bancard\Tests\TestCase;
use Omnipay\Common\Exception\InvalidRequestException;

class BillingRequestsTest extends TestCase
{
    /**
     * Create a client lookup.
     */
    private function fetchBillingClient(string $clientRuc): FetchBillingClientRequest
    {
        $request = new FetchBillingClientRequest($this->getHttpClient(), $this->getHttpRequest());

        return $request->initialize(array_merge($this->getDefaultOptions(), ['clientRuc' => $clientRuc]));
    }

    /**
     * Create an invoice cancellation.
     */
    private function cancelBilling(string $transactionId): CancelBillingRequest
    {
        $request = new CancelBillingRequest($this->getHttpClient(), $this->getHttpRequest());

        return $request->initialize(array_merge($this->getDefaultOptions(), ['transactionId' => $transactionId]));
    }

    /**
     * The client's data is looked up by RUC.
     */
    public function testFetchBillingClient(): void
    {
        $request = $this->fetchBillingClient('123456-7');

        $this->assertSame([
            'public_key' => 'test_public_key',
            'operation' => [
                'token' => md5('test_private_key' . 'billing_client_info'),
                'client_ruc' => '123456-7',
            ],
        ], $request->getData());

        $this->setMockHttpResponse('BillingClientSuccess.txt');
        $response = $request->send();

        $this->assertTrue($response->isSuccessful());
        $this->assertSame(['name' => 'John Doe', 'email' => 'john@example.com'], $response->getClient());

        $sent = $this->getMockedRequests()[0];
        $this->assertSame('POST', $sent->getMethod());
        $this->assertStringEndsWith('/vpos/api/0.3/billing/client_info', (string) $sent->getUri());
    }

    /**
     * An error response has no client.
     */
    public function testFetchBillingClientFailure(): void
    {
        $request = $this->fetchBillingClient('123456-7');
        $this->setMockHttpResponse('SingleBuyFailure.txt');
        $response = $request->send();

        $this->assertFalse($response->isSuccessful());
        $this->assertNull($response->getClient());
    }

    /**
     * The RUC is required and limited to 32 characters.
     *
     * @dataProvider invalidRucProvider
     */
    public function testInvalidRuc(string $clientRuc): void
    {
        $this->expectException(InvalidRequestException::class);

        $this->fetchBillingClient($clientRuc)->getData();
    }

    /**
     * RUCs outside the spec's limits.
     *
     * @return array<string, array{string}>
     */
    public static function invalidRucProvider(): array
    {
        return [
            'empty' => [''],
            '33 characters' => [str_repeat('1', 33)],
        ];
    }

    /**
     * An invoice is cancelled by transaction ID.
     */
    public function testCancelBilling(): void
    {
        $request = $this->cancelBilling('12345');

        $this->assertSame([
            'public_key' => 'test_public_key',
            'operation' => [
                'token' => md5('test_private_key' . '12345' . 'billing_cancel'),
                'shop_process_id' => '12345',
            ],
        ], $request->getData());

        $this->setMockHttpResponse('CancelBillingSuccess.txt');

        $this->assertTrue($request->send()->isSuccessful());

        $sent = $this->getMockedRequests()[0];
        $this->assertSame('POST', $sent->getMethod());
        $this->assertStringEndsWith('/vpos/api/0.3/billing/cancel', (string) $sent->getUri());
    }

    /**
     * The transaction ID to cancel must be an integer.
     */
    public function testCancelBillingTransactionIdMustBeInteger(): void
    {
        $this->expectException(InvalidRequestException::class);

        $this->cancelBilling('ORDER-1')->getData();
    }
}
