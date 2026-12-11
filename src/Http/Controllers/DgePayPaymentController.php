<?php

namespace Shakhawat\DgePay\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Shakhawat\DgePay\Facades\DgePay;
use Throwable;

class DgePayPaymentController extends Controller
{
    /**
     * GET /dgepay/pay  (signed URL from DgePay::payUrl())
     *
     * The "signed" middleware already rejected the request if amount or txn id was changed.
     */
    public function pay(Request $request)
    {
        $data = $request->only(['amount', 'unique_txn_id', 'note', 'payment_method', 'unique_user_reference', 'meta_data']);

        // Remember the amount we asked for, so the callback can check DGePay charged the same.
        Cache::put($this->cacheKey($data['unique_txn_id']), $data['amount'], now()->addDay());

        try {
            return redirect()->away(DgePay::initiate($data));
        } catch (Throwable $e) {
            Log::error('DGePay initiate failed', ['txn_id' => $data['unique_txn_id'], 'error' => $e->getMessage()]);

            return $this->finish(false, $data['unique_txn_id'], null, 'Payment could not be started. Please try again.');
        }
    }

    /**
     * GET /dgepay/callback
     *
     * DGePay sends the customer here after payment. The callback data is NOT signed
     * (anyone could fake it), so we only take the txn id from it and ask DGePay's
     * server for the real status.
     */
    public function callback(Request $request)
    {
        $callback = DgePay::decrypt((string) $request->query('data'));
        $txnId = $callback['unique_txn_id'] ?? null;

        if (! $txnId) {
            return $this->finish(false, null, null, 'Invalid payment response.');
        }

        try {
            $status = DgePay::status($txnId);
        } catch (Throwable $e) {
            Log::error('DGePay status check failed', ['txn_id' => $txnId, 'error' => $e->getMessage()]);

            return $this->finish(false, $txnId, null, 'Could not verify the payment.');
        }

        $expectedAmount = Cache::pull($this->cacheKey($txnId)); // one-time use

        $paid = ($status['status_code'] ?? null) == 3
            && ($status['unique_txn_id'] ?? null) === $txnId
            && $expectedAmount !== null
            && round((float) ($status['amount'] ?? 0), 2) === round((float) $expectedAmount, 2);

        return $this->finish($paid, $txnId, $status, $paid ? 'Payment successful.' : 'Payment was not completed.');
    }

    /**
     * Send the customer to your success / fail page with the verified result in the session.
     */
    protected function finish(bool $paid, ?string $txnId, ?array $status, string $message)
    {
        return redirect(config($paid ? 'dgepay.success_url' : 'dgepay.fail_url'))->with('dgepay', [
            'paid'    => $paid,
            'txn_id'  => $txnId,
            'amount'  => $status['amount'] ?? null,
            'message' => $message,
            'status'  => $status,
        ]);
    }

    protected function cacheKey(string $txnId): string
    {
        return 'dgepay_txn_'.$txnId;
    }
}
