<?php

use App\Http\Controllers\DgePayPaymentController;
use Illuminate\Support\Facades\Route;

/*
| DGePay payment routes (loaded automatically by the DGePay package).
|
| Start a payment from your code with:
|     return redirect(DgePay::payUrl($order->amount, $order->txn_id));
*/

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
