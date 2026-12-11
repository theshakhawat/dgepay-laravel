<?php

use Illuminate\Support\Facades\Route;
use Shakhawat\DgePay\Http\Controllers\DgePayPaymentController;

Route::middleware(['web', 'throttle:30,1'])->prefix('dgepay')->name('dgepay.')->group(function () {

    // Start a payment. Only works with a signed link from DgePay::payUrl().
    Route::get('pay', [DgePayPaymentController::class, 'pay'])->middleware('signed')->name('pay');

    // DGePay sends the customer back here after payment.
    Route::get('callback', [DgePayPaymentController::class, 'callback'])->name('callback');

});
