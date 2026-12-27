# Omnipay: Bancard

**Bancard vPOS 2.0 gateway for the Omnipay PHP payment processing library**

[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg)](LICENSE)

[Omnipay](https://github.com/thephpleague/omnipay) is a framework agnostic, multi-gateway payment processing library for PHP. This package implements Bancard vPOS 2.0 support for Omnipay.

## Installation

```bash
composer require zrkb/omnipay-bancard
```

## Configuration

```php
use Omnipay\Omnipay;

$gateway = Omnipay::create('Bancard');

$gateway->setPublicKey('your_public_key');
$gateway->setPrivateKey('your_private_key');
$gateway->setTestMode(true); // Use staging environment
```

| Parameter | Description |
|---|---|
| `publicKey` | Your Bancard public key |
| `privateKey` | Your Bancard private key (used for token generation) |
| `testMode` | `true` for staging (`vpos.infonet.com.py:8888`), `false` for production |

## Usage

### Purchase (Single Buy — Redirect/Iframe)

Initiates a payment and redirects the customer to Bancard's payment page.

```php
$response = $gateway->purchase([
    'amount' => '150000.00',
    'currency' => 'PYG',
    'transactionId' => '12345',
    'description' => 'Order #12345',
    'returnUrl' => 'https://example.com/payment/return',
    'cancelUrl' => 'https://example.com/payment/cancel',
])->send();

if ($response->isRedirect()) {
    // Option 1: Full-page redirect
    $response->redirect();

    // Option 2: Get the process_id for Bancard's JavaScript checkout
    $processId = $response->getProcessId();
    $redirectUrl = $response->getRedirectUrl();
    $redirectData = $response->getRedirectData(); // ['process_id' => '...']
}
```

### Purchase with Stored Card (Charge)

Charges a previously registered card using its alias token. This is a server-to-server call with no redirect.

```php
$response = $gateway->purchase([
    'amount' => '50000.00',
    'currency' => 'PYG',
    'transactionId' => '99001',
    'aliasToken' => 'the_alias_token',
    'description' => 'Recurring charge',
])->send();

if ($response->isSuccessful()) {
    $authNumber = $response->getAuthorizationNumber();
    $ticketNumber = $response->getTicketNumber();
}
```

You can also use the standard Omnipay `cardReference` parameter — it maps to `aliasToken` automatically:

```php
$response = $gateway->purchase([
    'amount' => '50000.00',
    'currency' => 'PYG',
    'transactionId' => '99001',
    'cardReference' => 'the_alias_token',
    'description' => 'Recurring charge',
])->send();
```

`description` is required: Bancard rejects charges without it.

### Complete Purchase (Confirmation)

After the customer returns from Bancard's payment page, confirm the transaction:

```php
$response = $gateway->completePurchase([
    'transactionId' => '12345',
])->send();

if ($response->isSuccessful()) {
    $authNumber = $response->getAuthorizationNumber();
    $ticketNumber = $response->getTicketNumber();
    $responseCode = $response->getResponseCode();
    $amount = $response->getAmount();
    $security = $response->getSecurityInformation();
    // ['card_country' => 'PY', 'card_brand' => 'visa', 'risk_index' => 0]
} else {
    echo $response->getMessage(); // Why the payment was not approved
}
```

For charges, confirmations and preauthorization confirms, `isSuccessful()` is `true` only when the transaction was approved (response code `00`).

### Fetch Transaction

Same as `completePurchase()` — polls Bancard for the transaction status:

```php
$response = $gateway->fetchTransaction([
    'transactionId' => '12345',
])->send();

if ($response->isSuccessful()) {
    echo $response->getResponseDescription(); // "Transaccion aprobada"
}
```

### Void (Rollback)

Rolls back a completed transaction:

```php
$response = $gateway->void([
    'transactionId' => '12345',
])->send();

if ($response->isSuccessful()) {
    echo $response->getMessage(); // "Rollback successful"
}
```

### Create Card

Registers a new card via Bancard's redirect flow. The customer is redirected to enter their card details.

```php
$response = $gateway->createCard([
    'cardId' => '1',
    'userId' => '1001',
    'userCellPhone' => '0981000000',
    'userMail' => 'customer@example.com',
    'returnUrl' => 'https://example.com/cards/return',
])->send();

if ($response->isRedirect()) {
    $processId = $response->getProcessId();
    $response->redirect();
}
```

### Delete Card

Removes a registered card:

```php
$response = $gateway->deleteCard([
    'userId' => '1001',
    'aliasToken' => 'the_alias_token',
])->send();

if ($response->isSuccessful()) {
    echo $response->getMessage(); // "Card deleted successfully"
}
```

### Complete Authorize (Preauthorization Confirm)

Confirms a preauthorized transaction:

```php
$response = $gateway->completeAuthorize([
    'transactionId' => '12345',
])->send();

if ($response->isSuccessful()) {
    // Preauthorization confirmed
}
```

## API Reference

### Operations

| Omnipay Method | Bancard Operation | Endpoint |
|---|---|---|
| `purchase()` | Single Buy | `POST /vpos/api/0.3/single_buy` |
| `purchase()` + `aliasToken` | Charge | `POST /vpos/api/0.3/charge` |
| `completePurchase()` | Get Confirmation | `POST /vpos/api/0.3/single_buy/confirmations` |
| `fetchTransaction()` | Get Confirmation | `POST /vpos/api/0.3/single_buy/confirmations` |
| `void()` | Rollback | `POST /vpos/api/0.3/single_buy/rollback` |
| `createCard()` | Cards New | `POST /vpos/api/0.3/cards/new` |
| `deleteCard()` | Delete Card | `DELETE /vpos/api/0.3/users/{user_id}/cards` |
| `completeAuthorize()` | Preauthorization Confirm | `POST /vpos/api/0.3/preauthorizations/confirm` |

### Errors

Requests are validated before they are sent. These throw `Omnipay\Common\Exception\InvalidRequestException`:

- A required parameter that is missing or an empty string.
- A `transactionId` (max 15 digits), `cardId` or `userId` (max 19 digits) that is not an integer, or has leading zeros. Bancard only accepts integer IDs.

A response that is not JSON, such as a gateway error page, throws `Omnipay\Common\Exception\InvalidResponseException` with the HTTP status as its code.

### Token Generation

Each request includes an MD5 token for authentication. Tokens are generated automatically from your private key and operation-specific parameters — you don't need to handle this manually.

## Testing

```bash
composer install
./vendor/bin/phpunit
```

## License

MIT
