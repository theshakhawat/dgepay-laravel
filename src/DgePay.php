<?php

namespace Shakhawat\DgePay;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class DgePay
{
    /**
     * Ready-made payment link (recommended).
     *
     * The payment data is kept on the server (cache) and the link only carries a
     * random one-time token, so the customer cannot see or change the amount.
     * The link works once and expires in 30 minutes.
     *
     * return redirect(DgePay::payUrl($order->amount, $order->txn_id, ['note' => "Order #{$order->id}"]));
     */
    public function payUrl(int|float|string $amount, ?string $txnId = null, array $extra = []): string
    {
        $allowed = ['note', 'payment_method', 'payee_information', 'customer_token', 'unique_user_reference', 'meta_data', 'ipn_redirect_url'];
        $token = Str::random(40);

        Cache::put('dgepay_pay_'.$token, [
            'amount'        => number_format((float) $amount, 2, '.', ''),
            'unique_txn_id' => $txnId ?? $this->newTxnId(),
        ] + array_intersect_key($extra, array_flip($allowed)), now()->addMinutes(30));

        return route('dgepay.initiate', $token);
    }

    /**
     * Get (and delete) the payment data behind a payUrl() token. Null if invalid, used or expired.
     */
    public function pullPayment(string $token): ?array
    {
        return Cache::pull('dgepay_pay_'.$token);
    }

    /**
     * Start a payment. Returns the DGePay payment page URL.
     *
     * DgePay::initiate(['amount' => 500, 'unique_txn_id' => 'ORDER-1', 'note' => 'Order #1'])
     */
    public function initiate(array $data): string
    {
        // These are always sent (null when empty), as the DGePay docs require.
        $payload = [
            'amount'            => round((float) $data['amount'], 2), // a number: signed as "500.0"
            'unique_txn_id'     => $data['unique_txn_id'] ?? $this->newTxnId(),
            'redirect_url'      => $data['redirect_url'] ?? route('dgepay.callback'),
            'note'              => $data['note'] ?? null,
            'customer_token'    => $data['customer_token'] ?? null,
            'payee_information' => $data['payee_information'] ?? null,  // ['dial_code' => '+88', 'phone_number' => '...']
            'payment_method'    => $data['payment_method'] ?? null,     // e.g. "2002" = bKash, "2013" = Nagad
        ];

        // These are sent only when they have a value (null breaks DGePay's signature check).
        foreach (['meta_data', 'unique_user_reference', 'ipn_redirect_url'] as $key) {
            if (! empty($data[$key])) {
                $payload[$key] = $data[$key];
            }
        }

        $response = $this->post('initiate_payment', $payload);

        return $response['data']['webview_url'];
    }

    /**
     * Get a transaction's status from DGePay.
     * status_code 3 = success, 8 = cancelled.
     */
    public function status(string $txnId): array
    {
        $response = $this->post('check_transaction_status', ['unique_txn_id' => $txnId]);

        return $response['data'];
    }

    /**
     * Decrypt the "data" that DGePay adds to the callback URL.
     */
    public function decrypt(string $data): ?array
    {
        $data = str_replace(' ', '+', $data); // URLs turn "+" into spaces

        $json = openssl_decrypt($data, 'AES-128-ECB', $this->credential('client_secret'));

        return $json ? json_decode($json, true) : null;
    }

    /**
     * Send a signed + encrypted request to DGePay.
     */
    protected function post(string $endpoint, array $payload): array
    {
        $body = openssl_encrypt($this->json($payload), 'AES-128-ECB', $this->credential('client_secret'));

        $response = Http::withToken($this->token())
            ->withHeaders(['Signature' => $this->signature($payload)])
            ->withBody($body, 'application/json')
            ->post($this->url($endpoint))
            ->json();

        if (empty($response['data'])) {
            throw new RuntimeException('DGePay: '.($response['error'][0] ?? 'request failed'));
        }

        return $response;
    }

    /**
     * Get an access token (cached for 50 minutes).
     */
    protected function token(): string
    {
        return Cache::remember('dgepay_token_'.(config('dgepay.sandbox') ? 'sandbox' : 'live'), 3000, function () {
            $id = $this->credential('client_id');
            $secret = $this->credential('client_secret');

            $response = Http::withBasicAuth($id, $secret)
                ->post($this->url('authenticate'), ['client_id' => $id, 'client_secret' => $secret])
                ->json();

            return $response['data']['access_token']
                ?? throw new RuntimeException('DGePay: authentication failed');
        });
    }

    /**
     * Signature (same as DGePay's official Postman collection):
     * sort top-level keys → JSON → remove { } " : , and spaces → HMAC-SHA256 with api_key → base64
     */
    protected function signature(array $payload): string
    {
        ksort($payload);

        $text = preg_replace('/[{"}:, ]/', '', $this->json($payload));

        return base64_encode(hash_hmac('sha256', $text, $this->credential('api_key'), true));
    }

    /**
     * JSON like JavaScript's JSON.stringify (no "\/" escaping).
     */
    protected function json(array $data): string
    {
        // PRESERVE_ZERO_FRACTION: 15.0 stays "15.0" like Java's Double (DGePay is Java).
        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    }

    protected function newTxnId(): string
    {
        return 'DG'.now()->format('YmdHis').Str::upper(Str::random(6));
    }

    protected function url(string $endpoint): string
    {
        return rtrim($this->credential('base_url'), '/').'/payment_gateway/'.$endpoint;
    }

    /**
     * Read a credential for the current mode (DGEPAY_SANDBOX=true → sandbox, false → live).
     */
    protected function credential(string $key): string
    {
        $mode = config('dgepay.sandbox') ? 'sandbox' : 'live';

        return (string) config("dgepay.{$mode}_credentials.{$key}");
    }
}
