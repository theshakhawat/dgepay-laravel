<?php

namespace Shakhawat\DgePay\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Shakhawat\DgePay\Facades\DgePay;
use Throwable;

class CallbackController extends Controller
{
    /**
     * DGePay redirects the customer here after payment.
     *
     * The callback data is not signed (anyone could fake it), so we only take
     * the transaction id from it and ask DGePay for the real status.
     */
    public function __invoke(Request $request)
    {
        $callback = DgePay::decrypt((string) $request->query('data'));
        $txnId = $callback['unique_txn_id'] ?? null;

        try {
            $status = $txnId ? DgePay::status($txnId) : null;
        } catch (Throwable) {
            $status = null;
        }

        $paid = ($status['status_code'] ?? null) == 3;

        // Your success/fail page can read session('dgepay') — it is verified by DGePay.
        return redirect(config($paid ? 'dgepay.success_url' : 'dgepay.fail_url'))
            ->with('dgepay', [
                'paid'   => $paid,
                'txn_id' => $txnId,
                'status' => $status,
            ]);
    }
}
