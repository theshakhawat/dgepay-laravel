# DGePay for Laravel

A ready-made DGePay payment gateway for Laravel 10, 11, 12 and 13.

## 1. Install

```bash
composer require theshakhawat/dgepay-laravel
```

These files are added to your project automatically, so you can edit them:

```
config/dgepay.php
routes/dgepay.php
app/Http/Controllers/DgePayPaymentController.php
resources/views/dgepay/success.blade.php
resources/views/dgepay/failed.blade.php
```

> If they did not appear, run `php artisan vendor:publish --tag=dgepay`.
>
> **Upgrading from v1.2?** Run `php artisan vendor:publish --tag=dgepay --force`. This overwrites the published files, so back up your edits first.

## 2. `.env`

```env
DGEPAY_SANDBOX=true          # true = sandbox (test), false = live

DGEPAY_SANDBOX_CLIENT_ID=
DGEPAY_SANDBOX_CLIENT_SECRET=
DGEPAY_SANDBOX_API_KEY=

DGEPAY_LIVE_CLIENT_ID=
DGEPAY_LIVE_CLIENT_SECRET=
DGEPAY_LIVE_API_KEY=
```

## 3. Routes: `routes/dgepay.php`

This file is loaded automatically. You don't need to add anything to `routes/web.php`.

```php
Route::middleware(['web', 'throttle:30,1'])
    ->prefix('dgepay')
    ->name('dgepay.')
    ->controller(DgePayPaymentController::class)
    ->group(function () {
        Route::get('initiate/{token}', 'initiate')->name('initiate');              // one-time link from payUrl()
        Route::get('callback', 'callback')->name('callback');                       // DGePay returns here
        Route::get('success', 'success')->name('success');
        Route::get('failed', 'failed')->name('failed');
    });
```

## 4. Controller: `app/Http/Controllers/DgePayPaymentController.php`

**initiate**: starts the payment and sends the customer to DGePay.

```php
public function initiate(string $token)
{
    $data = DgePay::pullPayment($token);   // amount + txn id stored on the server

    if (! $data) {
        return $this->failedRedirect(null, 'This payment link is invalid or has expired.');
    }

    Cache::put('dgepay_txn_'.$data['unique_txn_id'], $data['amount'], now()->addDay());

    try {
        return redirect()->away(DgePay::initiate($data));
    } catch (Throwable $e) {
        return $this->failedRedirect($data['unique_txn_id'], 'Payment could not be started. Please try again.');
    }
}
```

**callback**: DGePay returns here. It verifies the payment with DGePay's server, then shows the success or failed page.

```php
public function callback(Request $request)
{
    $txnId  = DgePay::decrypt((string) $request->query('data'))['unique_txn_id'] ?? null;
    $status = DgePay::status($txnId);                       // ask DGePay's server
    $expectedAmount = Cache::pull('dgepay_txn_'.$txnId);

    $paid = $status['status_code'] == 3                    // 3 = success
        && $status['unique_txn_id'] === $txnId
        && round($status['amount'], 2) === round($expectedAmount, 2);

    if (! $paid) {
        return $this->failedRedirect($txnId, 'Payment was not completed.', $status);
    }

    // TODO: mark your order as paid here
    // Order::where('txn_id', $txnId)->update(['status' => 'paid']);

    return redirect()->route('dgepay.success')->with('dgepay', [...]);
}
```

The `success()` and `failed()` methods show the two views. The full controller in your project also has error handling.

## 5. Take a payment

From any controller in your app:

```php
use Shakhawat\DgePay\Facades\DgePay;

return redirect(DgePay::payUrl($order->amount, $order->txn_id));
```

Then:

```
DgePay::payUrl()  →  /dgepay/initiate  →  DGePay payment page  →  /dgepay/callback
                                                                     ├─ paid      → /dgepay/success  (success.blade.php)
                                                                     └─ not paid  → /dgepay/failed   (failed.blade.php)
```

## 6. Views

`resources/views/dgepay/success.blade.php` and `failed.blade.php` are simple Tailwind CSS pages, loaded from the Tailwind CDN, so no build step is needed. Edit them to match your design.

## Security

- **One-time link.** The amount and txn id stay on your server. A `payUrl()` link carries only a random 40-character token. It works once and expires in 30 minutes.
- **Server check.** The callback data is never trusted. The real status always comes from DGePay's server.
- **Amount check.** The payment counts as paid only if DGePay received the same amount you asked for.
- **One-time result.** Replaying a callback does not mark the payment paid again.
- **Rate limit.** All routes allow 30 requests per minute.

## Going live

Set `DGEPAY_SANDBOX=false`, fill in the `DGEPAY_LIVE_*` keys, then run `php artisan config:clear`.

## License

MIT
