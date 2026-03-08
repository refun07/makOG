<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Gateway Error</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
<div class="mx-auto flex min-h-screen max-w-2xl items-center px-4 py-12">
    <div class="w-full rounded-2xl bg-white p-8 shadow-lg">
        <p class="text-xs uppercase tracking-[0.25em] text-slate-500">BD Billing Platform</p>
        <h1 class="mt-2 text-2xl font-semibold text-rose-700">Unable to initialize payment session</h1>
        <p class="mt-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errorMessage }}</p>
        <p class="mt-3 text-sm text-slate-600">{{ $suggestion }}</p>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('checkout.show', ['token' => $paymentLink->token]) }}" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Try again</a>
            <a href="https://developer.sslcommerz.com/" target="_blank" rel="noreferrer" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">SSLCommerz Docs</a>
        </div>
    </div>
</div>
</body>
</html>
