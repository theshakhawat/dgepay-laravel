<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment successful</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gray-50 flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-8 text-center shadow-lg">
        <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-green-100">
            <svg class="h-8 w-8 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </div>

        <h1 class="text-2xl font-bold text-gray-900">Payment successful</h1>
        <p class="mt-2 text-gray-500">Thank you! Your payment has been received.</p>

        @if ($payment)
            <dl class="mt-6 divide-y divide-gray-100 rounded-xl bg-gray-50 text-left text-sm">
                <div class="flex justify-between px-4 py-3">
                    <dt class="text-gray-500">Transaction ID</dt>
                    <dd class="font-medium text-gray-900">{{ $payment['txn_id'] }}</dd>
                </div>
                @if ($payment['amount'])
                    <div class="flex justify-between px-4 py-3">
                        <dt class="text-gray-500">Amount</dt>
                        <dd class="font-medium text-gray-900">৳ {{ number_format((float) $payment['amount'], 2) }}</dd>
                    </div>
                @endif
                @if ($payment['payment_method'])
                    <div class="flex justify-between px-4 py-3">
                        <dt class="text-gray-500">Paid with</dt>
                        <dd class="font-medium text-gray-900">{{ $payment['payment_method'] }}</dd>
                    </div>
                @endif
            </dl>
        @endif

        <a href="{{ url('/') }}"
           class="mt-8 inline-block w-full rounded-xl bg-green-600 px-4 py-3 font-semibold text-white hover:bg-green-700">
            Back to home
        </a>
    </div>
</body>
</html>
