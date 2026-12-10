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

## Full example (production)

A complete checkout flow: create an order, send the customer to DGePay, then mark the order paid once DGePay confirms the payment.

### 1. Migration

```php
// database/migrations/xxxx_xx_xx_create_orders_table.php
Schema::create('orders', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained();
    $table->string('txn_id')->unique();               // sent to DGePay as unique_txn_id
    $table->decimal('amount', 10, 2);
    $table->string('status')->default('pending');     // pending | paid | failed
    $table->string('gateway_txn_number')->nullable(); // DGePay txn_number
    $table->string('payment_method')->nullable();     // bKash, Nagad, ...
    $table->timestamp('paid_at')->nullable();
    $table->timestamps();
});
```

### 2. Model

```php
// app/Models/Order.php
class Order extends Model
{
    protected $fillable = ['user_id', 'txn_id', 'amount', 'status', 'gateway_txn_number', 'payment_method', 'paid_at'];

    protected $casts = ['paid_at' => 'datetime'];
}
```

### 3. Routes

```php
// routes/web.php
use App\Http\Controllers\PaymentController;

Route::middleware('auth')->group(function () {
    Route::post('/checkout', [PaymentController::class, 'checkout'])->name('checkout');
    Route::get('/payment/success', [PaymentController::class, 'success'])->name('payment.success');
    Route::get('/payment/failed', [PaymentController::class, 'failed'])->name('payment.failed');
});
```

`.env`:

```env
DGEPAY_SUCCESS_URL=/payment/success
DGEPAY_FAIL_URL=/payment/failed
```

### 4. Controller

```php
// app/Http/Controllers/PaymentController.php
namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Shakhawat\DgePay\Facades\DgePay;

class PaymentController extends Controller
{
    /**
     * Step 1: create a pending order and send the customer to DGePay.
     */
    public function checkout(Request $request)
    {
        $request->validate(['amount' => 'required|numeric|min:10']);

        $order = Order::create([
            'user_id' => $request->user()->id,
            'txn_id'  => 'ORD-'.Str::upper(Str::random(12)),
            'amount'  => $request->amount,
        ]);

        try {
            $paymentUrl = DgePay::initiate([
                'amount'        => $order->amount,
                'unique_txn_id' => $order->txn_id,
                'note'          => "Order #{$order->id}",
            ]);
        } catch (\Throwable $e) {
            Log::error('DGePay initiate failed', ['order' => $order->id, 'error' => $e->getMessage()]);
            $order->update(['status' => 'failed']);

            return back()->with('error', 'Payment could not be started. Please try again.');
        }

        return redirect()->away($paymentUrl);
    }

    /**
     * Step 2: DGePay → /dgepay/callback (package verifies) → here.
     */
    public function success()
    {
        $result = session('dgepay');

        // Opened directly, without a payment
        if (! $result || ! $result['paid']) {
            return redirect()->route('payment.failed');
        }

        $order = Order::where('txn_id', $result['txn_id'])->firstOrFail();

        // Only update a pending order (safe if the page is refreshed)
        // and only if the amount DGePay received matches the order.
        $paidAmount = (float) ($result['status']['amount'] ?? 0);

        if ($order->status === 'pending' && round($paidAmount, 2) === round((float) $order->amount, 2)) {
            $order->update([
                'status'             => 'paid',
                'gateway_txn_number' => $result['status']['txn_number'] ?? null,
                'payment_method'     => $result['status']['payment_method'] ?? null,
                'paid_at'            => now(),
            ]);
        }

        if ($order->status !== 'paid') {
            Log::warning('DGePay amount mismatch', ['order' => $order->id, 'paid' => $paidAmount]);

            return redirect()->route('payment.failed');
        }

        return view('payment.success', compact('order'));
    }

    public function failed()
    {
        $result = session('dgepay');

        if ($result && $result['txn_id']) {
            Order::where('txn_id', $result['txn_id'])->where('status', 'pending')->update(['status' => 'failed']);
        }

        return view('payment.failed');
    }
}
```

### 5. Checkout form

```blade
<form method="POST" action="{{ route('checkout') }}">
    @csrf
    <input type="number" name="amount" value="500">
    <button type="submit">Pay with DGePay</button>
</form>

@if (session('error'))
    <p>{{ session('error') }}</p>
@endif
```

### How it works

```
Customer clicks Pay
   → PaymentController@checkout   creates a pending order, calls DgePay::initiate()
   → DGePay payment page           customer pays with bKash / Nagad / card
   → /dgepay/callback              package asks DGePay for the real status
   → /payment/success or /failed   your controller updates the order
```

**Security:** never trust the callback URL by itself. The package confirms every payment with DGePay's server before it sets `paid => true`, and the example also checks that the amount matches the order.

### Going live

Set `DGEPAY_SANDBOX=false` and fill in the `DGEPAY_LIVE_*` keys. Then run `php artisan config:clear`.

## License

MIT
