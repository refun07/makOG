<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment {{ ucfirst($status) }} | BD Billing Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950 text-slate-100">
@php
    $statusMap = [
        'success' => [
            'title' => 'Payment completed successfully',
            'badge' => 'Successful',
            'accent' => 'emerald',
            'copy' => 'Your payment is verified by BD Billing Platform. Invoice and subscription records are updated.',
        ],
        'fail' => [
            'title' => 'Payment failed',
            'badge' => 'Failed',
            'accent' => 'rose',
            'copy' => 'The payment could not be completed. You can retry from the payment link.',
        ],
        'cancel' => [
            'title' => 'Payment canceled',
            'badge' => 'Canceled',
            'accent' => 'amber',
            'copy' => 'The payment was canceled before completion.',
        ],
    ];
    $ui = $statusMap[$status] ?? $statusMap['fail'];
    $accent = $ui['accent'];
    $invoiceLabel = $transaction?->invoice?->invoice_number;
    if (! $invoiceLabel && $transaction?->invoice_id) {
        $invoiceLabel = '#'.$transaction->invoice_id;
    }
@endphp
<div class="mx-auto flex min-h-screen max-w-3xl items-center px-4 py-10">
    <div class="w-full overflow-hidden rounded-3xl border border-slate-800 bg-slate-900/80 shadow-2xl">
        <div class="bg-slate-800/70 px-6 py-5 sm:px-8">
            <p class="text-xs uppercase tracking-[0.3em] text-slate-400">BD Billing Platform</p>
            <div class="mt-4 flex items-start justify-between gap-4">
                <div>
                    <span class="inline-flex items-center rounded-full border border-{{ $accent }}-500/40 bg-{{ $accent }}-500/15 px-3 py-1 text-xs font-semibold text-{{ $accent }}-300">
                        {{ $ui['badge'] }}
                    </span>
                    <h1 class="mt-3 text-2xl font-semibold sm:text-3xl">{{ $ui['title'] }}</h1>
                </div>
                <div class="hidden h-12 w-12 items-center justify-center rounded-xl border border-{{ $accent }}-500/40 bg-{{ $accent }}-500/15 text-{{ $accent }}-300 sm:flex">
                    @if($status === 'success')
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    @elseif($status === 'cancel')
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M4.93 19h14.14c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.2 16c-.77 1.33.19 3 1.73 3z" />
                        </svg>
                    @else
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    @endif
                </div>
            </div>
            <p class="mt-4 max-w-2xl text-sm text-slate-300">{{ $ui['copy'] }}</p>
        </div>

        <div class="px-6 py-6 sm:px-8">
            <dl class="grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-800 bg-slate-950/70 px-4 py-3">
                    <dt class="text-xs uppercase tracking-wider text-slate-400">Transaction Reference</dt>
                    <dd class="mt-1 font-mono text-sm">{{ $transaction?->transaction_reference ?? 'N/A' }}</dd>
                </div>
                <div class="rounded-xl border border-slate-800 bg-slate-950/70 px-4 py-3">
                    <dt class="text-xs uppercase tracking-wider text-slate-400">Amount</dt>
                    <dd class="mt-1 text-sm">{{ $transaction?->currency ?? 'BDT' }} {{ number_format((float) ($transaction?->amount ?? 0), 2) }}</dd>
                </div>
                <div class="rounded-xl border border-slate-800 bg-slate-950/70 px-4 py-3">
                    <dt class="text-xs uppercase tracking-wider text-slate-400">Invoice</dt>
                    <dd class="mt-1 text-sm">{{ $invoiceLabel ?? 'N/A' }}</dd>
                </div>
                <div class="rounded-xl border border-slate-800 bg-slate-950/70 px-4 py-3">
                    <dt class="text-xs uppercase tracking-wider text-slate-400">Processed At</dt>
                    <dd class="mt-1 text-sm">{{ $transaction?->finalized_at?->timezone(config('app.timezone'))->format('d M Y, h:i A') ?? now()->timezone(config('app.timezone'))->format('d M Y, h:i A') }}</dd>
                </div>
            </dl>

            @if(!empty($merchant_redirect_blocked) && !empty($merchant_return_url))
                <div class="mt-5 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
                    Merchant return URL was skipped because it appears to be a placeholder or invalid domain:
                    <span class="font-mono text-xs break-all">{{ $merchant_return_url }}</span>
                </div>
            @endif

            <div class="mt-6 flex flex-wrap items-center gap-3">
                @if($transaction?->paymentLink)
                    <a href="{{ route('checkout.show', ['token' => $transaction->paymentLink->token]) }}" class="rounded-lg border border-slate-600 px-4 py-2 text-sm font-medium text-slate-200 transition hover:border-slate-500 hover:bg-slate-800">Open Payment Link</a>
                @endif
                <a href="{{ route('dashboard.login') }}" class="rounded-lg bg-{{ $accent }}-500 px-4 py-2 text-sm font-semibold text-slate-950 transition hover:bg-{{ $accent }}-400">Merchant Dashboard Login</a>
            </div>
        </div>

        <div class="border-t border-slate-800 bg-slate-950/80 px-6 py-4 text-xs text-slate-400 sm:px-8">
            Callback verification and payment state finalization were completed on platform backend before this page was shown.
        </div>
    </div>
</div>
</body>
</html>
