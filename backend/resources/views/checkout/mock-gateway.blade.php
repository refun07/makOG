<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mock SSLCommerz</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-900 text-slate-100">
<div class="mx-auto flex min-h-screen max-w-4xl items-center px-4 py-12">
    <div class="w-full rounded-2xl border border-slate-700 bg-slate-800 p-8 shadow-2xl">
        <p class="text-xs uppercase tracking-[0.25em] text-slate-400">Sandbox Mode</p>
        <h1 class="mt-2 text-2xl font-semibold">Mock SSLCommerz Gateway</h1>
        <p class="mt-2 text-sm text-slate-300">Transaction {{ $session->transaction->transaction_reference }} · {{ $session->transaction->currency }} {{ number_format($session->transaction->amount, 2) }}</p>

        <div class="mt-8 grid gap-3 md:grid-cols-3">
            <a class="rounded-lg bg-emerald-500 px-4 py-3 text-center font-semibold text-emerald-950" href="{{ $successUrl }}">Simulate Success</a>
            <a class="rounded-lg bg-amber-400 px-4 py-3 text-center font-semibold text-amber-950" href="{{ $failUrl }}">Simulate Failure</a>
            <a class="rounded-lg bg-rose-500 px-4 py-3 text-center font-semibold text-rose-950" href="{{ $cancelUrl }}">Simulate Cancel</a>
        </div>
    </div>
</div>
</body>
</html>
