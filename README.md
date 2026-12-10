# DGePay for Laravel

A simple DGePay payment gateway package for Laravel 10, 11 and 12.

## Files

```
config/dgepay.php                          credentials + success/fail URLs
routes/web.php                             GET /dgepay/callback
src/DgePay.php                             all the API logic (token, sign, encrypt, initiate, status)
src/Http/Controllers/CallbackController.php handles DGePay's redirect after payment
src/DgePayServiceProvider.php              loads config + routes
src/Facades/DgePay.php                     DgePay:: facade
```

## Install

```bash
composer require theshakhawat/dgepay-laravel
```

For local development, add this to your app's `composer.json`:

```json
"repositories": [{ "type": "path", "url": "../Packages/dgepay-laravel" }]
```

Then run `composer require theshakhawat/dgepay-laravel:@dev`.

## .env

```env
DGEPAY_SANDBOX=true          # true = sandbox (test), false = live

DGEPAY_SANDBOX_CLIENT_ID=
DGEPAY_SANDBOX_CLIENT_SECRET=
DGEPAY_SANDBOX_API_KEY=

DGEPAY_LIVE_CLIENT_ID=
DGEPAY_LIVE_CLIENT_SECRET=
DGEPAY_LIVE_API_KEY=

DGEPAY_SUCCESS_URL=/payment/success
DGEPAY_FAIL_URL=/payment/failed
```

## Usage

**1. Start a payment**

```php
use Shakhawat\DgePay\Facades\DgePay;

$url = DgePay::initiate([
    'amount'        => 500,
    'unique_txn_id' => $order->txn_id,   // optional, generated if missing
    'note'          => 'Order #12',      // optional
]);

return redirect()->away($url);
```

**2. After payment**

DGePay sends the customer to `/dgepay/callback`. The package checks the payment with DGePay, then redirects to your success or fail URL.
The verified result is stored in the session:

```php
// On your success page
$result = session('dgepay');
// ['paid' => true, 'txn_id' => 'ORDER-1', 'status' => [... DGePay status data ...]]

if ($result['paid'] ?? false) {
    Order::where('txn_id', $result['txn_id'])->update(['status' => 'paid']);
}
```

**3. Check a status any time**

```php
$status = DgePay::status('ORDER-1');   // status_code: 3 = success, 8 = cancelled
```

If something goes wrong, the package throws a `RuntimeException` that includes DGePay's error message.

## Known issue

The signature follows DGePay's official Postman collection. On the UAT sandbox, authentication and status checks work,
but `initiate` still returns **"Signature mismatch"**, even when the official Postman script is run as-is. This looks like a sandbox
account setup issue on DGePay's side, so ask DGePay support about it.

## License

MIT
