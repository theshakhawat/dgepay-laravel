<?php

return [

    // true = sandbox (test), false = live (real money)
    'sandbox' => env('DGEPAY_SANDBOX', true),

    // Sandbox (UAT) credentials
    'sandbox_credentials' => [
        'client_id'     => env('DGEPAY_SANDBOX_CLIENT_ID'),
        'client_secret' => env('DGEPAY_SANDBOX_CLIENT_SECRET'),
        'api_key'       => env('DGEPAY_SANDBOX_API_KEY'),
        'base_url'      => 'https://api-uat.dgepay.net/dipon/v3',
    ],

    // Live credentials
    'live_credentials' => [
        'client_id'     => env('DGEPAY_LIVE_CLIENT_ID'),
        'client_secret' => env('DGEPAY_LIVE_CLIENT_SECRET'),
        'api_key'       => env('DGEPAY_LIVE_API_KEY'),
        'base_url'      => 'https://apiv2.dgepay.net/dipon/v3',
    ],

];
