# Omnipay: Bancard

**Bancard vPOS 2.0 gateway for the Omnipay PHP payment processing library**

[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg)](LICENSE)

[Omnipay](https://github.com/thephpleague/omnipay) is a framework agnostic, multi-gateway payment processing library for PHP. This package implements Bancard vPOS 2.0 support for Omnipay.

## Installation

```bash
composer require league/omnipay zrkb/omnipay-bancard
```

`league/omnipay` installs an HTTP client. If your project already has a PSR-18 client, such as Guzzle 7, `zrkb/omnipay-bancard` is enough.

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
    // Option 1: Send the customer to Bancard
    $response->redirect();

    // Option 2: Mount the form in your own page (see "Forms in Your Own Page")
    $processId = $response->getProcessId();
}
```

Optional parameters, also accepted by charges and preauthorizations:

| Parameter | Description |
|---|---|
| `ivaAmount` | IVA amount, for commerces under the digital services law |
| `additionalData` | Bancard's `additional_data`; the description is sent when it is not set |
| `billing` | Electronic invoice data, sent as is (see [Electronic Invoicing](#electronic-invoicing)) |

### Forms in Your Own Page

Every response with `isRedirect()` is completed in a Bancard form. `redirect()` handles all of them. For card registrations, 3DS, preauthorizations and Zimple it renders a page that mounts the form, because Bancard's script is what returns the customer to `returnUrl`. Don't send the customer to `getRedirectUrl()` yourself in those cases.

To mount the form in your own page instead:

```php
<div id="bancard-checkout"></div>
<script src="<?= $response->getCheckoutScriptUrl() ?>"></script>
<script>
    Bancard.<?= $response->getCheckoutForm()->value ?>.createForm(
        'bancard-checkout',
        <?= json_encode($response->getProcessId(), JSON_HEX_TAG) ?>,
        {}
    );
</script>
```

| Response | Form |
|---|---|
| Purchase or authorize | `Bancard.Checkout` |
| Purchase with `zimplePhone` | `Bancard.Zimple` |
| Create card | `Bancard.Cards` |
| Charge that needs 3DS | `Bancard.Charge3DS` |

`$gateway->getCheckoutScriptUrl()` returns the script's URL without a response.

### Purchase with Zimple

Pass the phone number of the customer's Zimple wallet:

```php
$response = $gateway->purchase([
    'amount' => '150000.00',
    'currency' => 'PYG',
    'transactionId' => '12346',
    'description' => 'Order #12346',
    'returnUrl' => 'https://example.com/payment/return',
    'zimplePhone' => '0981123456',
])->send();
```

### Purchase with Stored Card (Charge)

Charges a card registered with [`createCard()`](#create-card):

```php
$response = $gateway->purchase([
    'amount' => '50000.00',
    'currency' => 'PYG',
    'transactionId' => '99001',
    'userId' => '1001',
    'cardId' => '1',
    'description' => 'Monthly plan',
    'returnUrl' => 'https://example.com/payment/return', // Where 3DS returns the customer
])->send();

if ($response->isSuccessful()) {
    $reference = $response->getTransactionReference(); // Ticket number
    $authNumber = $response->getAuthorizationNumber();
} elseif ($response->isRedirect()) {
    $response->redirect(); // The card needs 3DS authentication
} else {
    echo $response->getMessage(); // Why the charge was not approved
}
```

- `description` is required: Bancard rejects charges without it.
- `numberOfPayments` sets the installments. It defaults to `1`, the only value debit cards accept.
- This sends two requests: one for a fresh alias token, one for the charge. If the user has no such card, nothing is charged and `getCode()` is `CardNotFoundError`.
- Bancard blocks a card at your commerce for 30 days after 7 rejected payments in 24 hours. Don't retry rejected charges automatically.

If you already have an alias token from [`listCards()`](#list-cards), pass it as `aliasToken` (or `cardReference`) instead of `userId` and `cardId`. Alias tokens are single-use and expire within minutes, so don't store them.

### Accept Notification (Confirmation Callback)

Bancard POSTs the result of each payment to the confirmation URL set in its commerce portal:

```php
use Omnipay\Bancard\Message\Notification;
use Omnipay\Common\Exception\InvalidResponseException;
use Omnipay\Common\Message\NotificationInterface;

$notification = $gateway->acceptNotification();

try {
    $status = $notification->getTransactionStatus();
} catch (InvalidResponseException $e) {
    http_response_code(400); // Forged or malformed
    exit;
}

$transactionId = $notification->getTransactionId();
$amount = $notification->getAmount(); // Check it against your order

if ($status === NotificationInterface::STATUS_COMPLETED) {
    $reference = $notification->getTransactionReference();
} else {
    $reason = $notification->getMessage();
}

header('Content-Type: application/json');
echo json_encode(Notification::ACKNOWLEDGEMENT); // {"status":"success"}
```

Every getter verifies Bancard's token first, so forged data is never returned. Answer with HTTP 200 within 30 seconds.

The token covers the transaction ID, amount and currency, but not the result. To be sure of an approval, confirm it with [`fetchTransaction()`](#fetch-transaction).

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

Request the payment details to know how the customer paid:

```php
$response = $gateway->fetchTransaction([
    'transactionId' => '12345',
    'extraResponseAttributes' => ['confirmation.extra_attributes'],
])->send();

$response->getPaymentCardType();         // "credit", "debit" or "account_debit"
$response->getPaymentCardBrand();        // "MC"
$response->getPaymentMaskedCardNumber(); // "541863******0014"
$response->getPaymentOrigin();           // "VPOS-FORM"
```

While the customer has not paid, `isSuccessful()` is `false` and `getCode()` is `PaymentNotFoundError`.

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

Registers a card the customer enters in Bancard's card form. Store the `cardId` and `userId` you choose; they identify the card for later charges. A user can have up to 5 cards.

```php
$response = $gateway->createCard([
    'cardId' => '1',
    'userId' => '1001',
    'userCellPhone' => '0981000000',
    'userMail' => 'customer@example.com',
    'returnUrl' => 'https://example.com/cards/return',
])->send();

if ($response->isRedirect()) {
    $response->redirect();
}
```

Bancard then returns the customer to `returnUrl` with `?status=add_new_card_success`, or `?status=add_new_card_fail&description=...`. Customers can change that URL, so check the result with `listCards()`.

### List Cards

```php
$response = $gateway->listCards([
    'userId' => '1001',
])->send();

foreach ($response->getCards() as $card) {
    echo $card['card_masked_number']; // Also card_id, alias_token, card_brand, card_type, expiration_date
}

$card = $response->findCard('1'); // By card ID, or null
```

### Delete Card

Removes a registered card. It needs a fresh alias token:

```php
$card = $gateway->listCards(['userId' => '1001'])->send()->findCard('1');

$response = $gateway->deleteCard([
    'userId' => '1001',
    'aliasToken' => $card['alias_token'],
])->send();

if ($response->isSuccessful()) {
    echo $response->getMessage(); // "Card deleted successfully"
}
```

### Authorize (Preauthorization)

Reserves the funds without taking them. It accepts the same parameters as `purchase()`, stored cards included:

```php
$response = $gateway->authorize([
    'amount' => '150000.00',
    'currency' => 'PYG',
    'transactionId' => '12347',
    'description' => 'Booking #12347',
    'returnUrl' => 'https://example.com/payment/return',
])->send();

if ($response->isRedirect()) {
    $response->redirect();
}
```

### Complete Authorize (Preauthorization Confirm)

Takes the funds of a preauthorized transaction. Call it when you want to charge the customer, not when they return from the form:

```php
$response = $gateway->completeAuthorize([
    'transactionId' => '12347',
])->send();

if ($response->isSuccessful()) {
    // Funds taken
}
```

### Electronic Invoicing

Pass Bancard's `billing` object to `purchase()`, `authorize()` or `createCard()`. It is sent as is; see the vPOS specification for its fields. The notification then has the invoice:

```php
$notification->getInvoiceNumber(); // "001-001-0002563"
$notification->getCdc();           // Control code
```

Look up a client by RUC, or cancel an invoice:

```php
$client = $gateway->fetchBillingClient(['clientRuc' => '123456-7'])->send()->getClient();

$response = $gateway->cancelBilling(['transactionId' => '12345'])->send();
```

## API Reference

### Operations

| Omnipay Method | Bancard Operation | Endpoint |
|---|---|---|
| `purchase()` | Single Buy | `POST /vpos/api/0.3/single_buy` |
| `purchase()` + `aliasToken` | Charge | `POST /vpos/api/0.3/charge` |
| `purchase()` + `userId` and `cardId` | Users Cards, then Charge | `POST /vpos/api/0.3/users/{user_id}/cards`, `POST /vpos/api/0.3/charge` |
| `authorize()` | Same as `purchase()`, with `preauthorization` | Same as `purchase()` |
| `acceptNotification()` | Confirmation callback | Bancard POSTs to your confirmation URL |
| `completePurchase()` | Get Confirmation | `POST /vpos/api/0.3/single_buy/confirmations` |
| `fetchTransaction()` | Get Confirmation | `POST /vpos/api/0.3/single_buy/confirmations` |
| `void()` | Rollback | `POST /vpos/api/0.3/single_buy/rollback` |
| `createCard()` | Cards New | `POST /vpos/api/0.3/cards/new` |
| `listCards()` | Users Cards | `POST /vpos/api/0.3/users/{user_id}/cards` |
| `deleteCard()` | Delete Card | `DELETE /vpos/api/0.3/users/{user_id}/cards` |
| `completeAuthorize()` | Preauthorization Confirm | `POST /vpos/api/0.3/preauthorizations/confirm` |
| `fetchBillingClient()` | Billing Client Info | `POST /vpos/api/0.3/billing/client_info` |
| `cancelBilling()` | Billing Cancel | `POST /vpos/api/0.3/billing/cancel` |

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

The smoke suite sends real requests to Bancard staging. It is skipped without credentials:

```bash
BANCARD_STAGING_PUBLIC_KEY=... \
BANCARD_STAGING_PRIVATE_KEY=... \
./vendor/bin/phpunit --testsuite smoke
```

| Optional variable | Effect |
|---|---|
| `BANCARD_STAGING_USER_ID` | Lists that user's cards |
| `BANCARD_STAGING_CARD_ID` | Charges that user's card, then rolls it back. Don't keep rerunning it if the charge is declined: Bancard blocks the card after 7 rejections |
| `BANCARD_STAGING_ZIMPLE_PHONE` | Starts a payment for that Zimple wallet, which must exist on staging |
| `BANCARD_STAGING_DELETE_CARD_ID` | Deletes that user's card for good |

## License

MIT
