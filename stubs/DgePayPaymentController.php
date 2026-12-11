<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Shakhawat\DgePay\Facades\DgePay;
use Throwable;

class DgePayPaymentController extends Controller
{
    /**
     * Start a payment.
     *
     * Opened through a link from DgePay::payUrl(). The amount and txn id are stored
     * on the server; the link only has a random one-time token.
     */
    public function initiate(string $token)
    {
        $data = DgePay::pullPayment($token);

        if (! $data) {
            return $this->failedRedirect(null, 'This payment link is invalid or has expired.');
        }

        // Remember the amount, so the callback can check DGePay charged the same.
        Cache::put('dgepay_txn_'.$data['unique_txn_id'], $data['amount'], now()->addDay());

        try {
            return redirect()->away(DgePay::initiate($data));
        } catch (Throwable $e) {
            Log::error('DGePay initiate failed', ['txn_id' => $data['unique_txn_id'], 'error' => $e->getMessage()]);

            return $this->failedRedirect($data['unique_txn_id'], 'Payment could not be started. Please try again.');
        }
    }

    /**
     * DGePay sends the customer here after payment.
     *
     * The callback data is NOT signed (anyone can fake it), so we only take the
     * txn id from it and ask DGePay's server for the real status.
     */
    public function callback(Request $request)
    {
        $txnId = DgePay::decrypt((string) $request->query('data'))['unique_txn_id'] ?? null;

        if (! $txnId) {
            return $this->failedRedirect(null, 'Invalid payment response.');
        }

        try {
            $status = DgePay::status($txnId);
        } catch (Throwable $e) {
            Log::error('DGePay status check failed', ['txn_id' => $txnId, 'error' => $e->getMessage()]);

            return $this->failedRedirect($txnId, 'Could not verify the payment.');
        }

        $expectedAmount = Cache::pull('dgepay_txn_'.$txnId); // one-time use

        $paid = ($status['status_code'] ?? null) == 3                  // 3 = success
            && ($status['unique_txn_id'] ?? null) === $txnId
            && $expectedAmount !== null
            && round((float) ($status['amount'] ?? 0), 2) === round((float) $expectedAmount, 2);

        if (! $paid) {
            return $this->failedRedirect($txnId, 'Payment was not completed.', $status);
        }

        // TODO: mark your order as paid here, for example:
        // Order::where('txn_id', $txnId)->where('status', 'pending')->update(['status' => 'paid']);

        return redirect()->route('dgepay.success')->with('dgepay', [
            'txn_id'         => $txnId,
            'amount'         => $status['amount'] ?? null,
            'payment_method' => $status['payment_method'] ?? null,
            'txn_number'     => $status['txn_number'] ?? null,
        ]);
    }

    public function success()
    {
        return view('dgepay.success', ['payment' => session('dgepay')]);
    }

    public function failed()
    {
        return view('dgepay.failed', ['payment' => session('dgepay')]);
    }

    protected function failedRedirect(?string $txnId, string $message, ?array $status = null)
    {
        // TODO (optional): mark your order as failed here.

        return redirect()->route('dgepay.failed')->with('dgepay', [
            'txn_id'  => $txnId,
            'message' => $message,
            'status'  => $status,
        ]);
    }
}
