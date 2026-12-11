# DGePay for Laravel

A simple, ready-made DGePay payment gateway for Laravel 10, 11, 12 and 13.

## Files

```
config/dgepay.php                          credentials + success/fail URLs
routes/web.php                             GET /dgepay/pay, GET /dgepay/callback
src/DgePay.php                             all the API logic (token, sign, encrypt, initiate, status)
src/Http/Controllers/DgePayPaymentController.php  /dgepay/pay + /dgepay/callback
src/DgePayServiceProvider.php              loads config + routes
src/Facades/DgePay.php                     DgePay:: facade
```

## Install

```bash
composer require theshakhawat/dgepay-laravel
```

The service provider and the `DgePay` facade are registered automatically.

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

### 1. Send the customer to pay

```php
use Shakhawat\DgePay\Facades\DgePay;

public function checkout(Order $order)
{
    return redirect(DgePay::payUrl($order->amount, $order->txn_id, ['note' => "Order #{$order->id}"]));
}
```

That's it. The package opens the DGePay payment page, and after payment it sends the customer to your
`DGEPAY_SUCCESS_URL` or `DGEPAY_FAIL_URL`.

### 2. Read the result on your success page

```php
public function success()
{
    $result = session('dgepay');
    // ['paid' => true, 'txn_id' => '...', 'amount' => '500.00', 'message' => '...', 'status' => [...]]

    if ($result['paid'] ?? false) {
        Order::where('txn_id', $result['txn_id'])->where('status', 'pending')->update(['status' => 'paid']);
    }
}
```

### Routes added by the package

| Route | What it does |
|---|---|
| `GET /dgepay/pay` | Starts the payment. Works only with a signed link from `DgePay::payUrl()`. |
| `GET /dgepay/callback` | DGePay returns here. Verifies the payment, then redirects to your success or fail URL. |

### Security

- **Signed pay link.** The link expires in 30 minutes. If anyone changes the amount or txn id, Laravel returns 403.
- **Server verification.** The callback data from the browser is never trusted. The package asks DGePay's server for the real status.
- **Amount check.** `paid` is `true` only if DGePay's status is success, the txn id matches, and the paid amount equals the amount you asked for.
- **One-time result.** Replaying the same callback does not mark the payment paid again.
- **Rate limit.** Both routes allow 30 requests per minute per user.

### Manual API (optional)

```php
$url    = DgePay::initiate(['amount' => 500, 'unique_txn_id' => 'ORDER-1']); // payment page URL
$status = DgePay::status('ORDER-1');                                         // status_code: 3 = success, 8 = cancelled
```

### Going live

Set `DGEPAY_SANDBOX=false`, fill in the `DGEPAY_LIVE_*` keys, then run `php artisan config:clear`.

## License

MIT
