<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hosted Checkout</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
<div class="mx-auto flex min-h-screen max-w-3xl items-center px-4 py-12">
    <div class="w-full rounded-2xl bg-white p-8 shadow-lg">
        <div class="mb-6">
            <p class="text-xs uppercase tracking-[0.25em] text-slate-500">BD Billing Platform</p>
            <h1 class="mt-2 text-2xl font-semibold">{{ $paymentLink->title }}</h1>
            <p class="mt-2 text-sm text-slate-500">Secure checkout powered by our platform-owned SSLCommerz integration.</p>
        </div>

        <dl class="space-y-3 text-sm">
            <div class="flex items-center justify-between rounded-lg bg-slate-50 px-4 py-3">
                <dt class="text-slate-600">Amount</dt>
                <dd class="font-semibold">{{ $paymentLink->currency }} {{ number_format($paymentLink->amount, 2) }}</dd>
            </div>
            <div class="flex items-center justify-between rounded-lg bg-slate-50 px-4 py-3">
                <dt class="text-slate-600">Reference</dt>
                <dd class="font-mono text-xs">{{ $paymentLink->token }}</dd>
            </div>
            <div class="flex items-center justify-between rounded-lg bg-slate-50 px-4 py-3">
                <dt class="text-slate-600">Payment methods</dt>
                <dd class="text-right">bKash, Nagad, Cards</dd>
            </div>
        </dl>

        <form method="POST" action="{{ route('checkout.start', ['token' => $paymentLink->token]) }}" class="mt-8">
            @csrf
            <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-3 text-sm font-semibold text-white hover:bg-slate-700">Continue to payment</button>
        </form>
    </div>
</div>
</body>
</html>
