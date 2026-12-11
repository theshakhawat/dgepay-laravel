<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment failed</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gray-50 flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-8 text-center shadow-lg">
        <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-red-100">
            <svg class="h-8 w-8 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </div>

        <h1 class="text-2xl font-bold text-gray-900">Payment failed</h1>
        <p class="mt-2 text-gray-500">{{ $payment['message'] ?? 'Your payment was not completed.' }}</p>

        @if (! empty($payment['txn_id']))
            <p class="mt-6 rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-500">
                Transaction ID: <span class="font-medium text-gray-900">{{ $payment['txn_id'] }}</span>
            </p>
        @endif

        <a href="{{ url('/') }}"
           class="mt-8 inline-block w-full rounded-xl bg-gray-900 px-4 py-3 font-semibold text-white hover:bg-gray-700">
            Back to home
        </a>
    </div>
</body>
</html>
