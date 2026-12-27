<?php

namespace Omnipay\Bancard\Tests;

use Omnipay\Tests\TestCase as OmnipayTestCase;

abstract class TestCase extends OmnipayTestCase
{
    /**
     * Get the credentials and environment shared by all tests.
     *
     * @return array<string, mixed>
     */
    protected function getDefaultOptions(): array
    {
        return [
            'publicKey' => 'test_public_key',
            'privateKey' => 'test_private_key',
            'testMode' => true,
        ];
    }
}
