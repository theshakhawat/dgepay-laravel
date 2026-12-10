<?php

use Illuminate\Support\Facades\Route;
use Shakhawat\DgePay\Http\Controllers\CallbackController;

// DGePay sends the customer back here after payment.
Route::middleware('web')
    ->get('dgepay/callback', CallbackController::class)
    ->name('dgepay.callback');
