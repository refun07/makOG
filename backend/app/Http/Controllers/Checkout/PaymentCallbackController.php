<?php

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Services\Billing\PaymentFinalizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PaymentCallbackController extends Controller
{
    public function __construct(private readonly PaymentFinalizationService $paymentFinalizationService)
    {
    }

    public function success(Request $request): View|RedirectResponse
    {
        $transaction = $this->paymentFinalizationService->process('success', $request->all());

        return $this->resolveResponse($transaction, 'success');
    }

    public function fail(Request $request): View|RedirectResponse
    {
        $transaction = $this->paymentFinalizationService->process('fail', $request->all());

        return $this->resolveResponse($transaction, 'fail');
    }

    public function cancel(Request $request): View|RedirectResponse
    {
        $transaction = $this->paymentFinalizationService->process('cancel', $request->all());

        return $this->resolveResponse($transaction, 'cancel');
    }

    public function ipn(Request $request): JsonResponse
    {
        $transaction = $this->paymentFinalizationService->process('ipn', $request->all());

        return response()->json([
            'message' => 'IPN processed',
            'transaction_reference' => $transaction?->transaction_reference,
            'status' => $transaction?->status,
        ]);
    }

    private function resolveResponse($transaction, string $status): View|RedirectResponse
    {
        $resolvedStatus = $this->resolveResultStatus($status, $transaction);
        $redirectUrl = $transaction?->paymentLink?->merchant_return_url;

        if (! $redirectUrl) {
            $organization = $transaction?->organization;
            $redirectUrl = match ($resolvedStatus) {
                'success' => $organization?->success_return_url,
                'fail' => $organization?->fail_return_url,
                'cancel' => $organization?->cancel_return_url,
                default => null,
            };
        }

        $shouldRedirectToMerchant = $this->shouldRedirectToMerchant($redirectUrl);

        if ($shouldRedirectToMerchant) {
            $query = http_build_query([
                'status' => $resolvedStatus,
                'transaction_reference' => $transaction?->transaction_reference,
                'invoice_id' => $transaction?->invoice_id,
                'subscription_id' => $transaction?->subscription_id,
            ]);

            return redirect()->away($redirectUrl.(str_contains($redirectUrl, '?') ? '&' : '?').$query);
        }

        return view('checkout.result', [
            'status' => $resolvedStatus,
            'transaction' => $transaction,
            'merchant_return_url' => $redirectUrl,
            'merchant_redirect_blocked' => filled($redirectUrl) && ! $shouldRedirectToMerchant,
        ]);
    }

    private function resolveResultStatus(string $callbackStatus, $transaction): string
    {
        if (! $transaction) {
            return $callbackStatus;
        }

        return match ($transaction->status) {
            'succeeded' => 'success',
            'failed' => 'fail',
            'canceled' => 'cancel',
            default => $callbackStatus,
        };
    }

    private function shouldRedirectToMerchant(?string $redirectUrl): bool
    {
        if (! is_string($redirectUrl) || trim($redirectUrl) === '') {
            return false;
        }

        if (! filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
            return false;
        }

        $scheme = strtolower((string) parse_url($redirectUrl, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower((string) parse_url($redirectUrl, PHP_URL_HOST));
        if ($host === '') {
            return false;
        }

        $blockedHosts = array_map('strtolower', (array) config('billing.blocked_return_hosts', []));
        if (in_array($host, $blockedHosts, true)) {
            return false;
        }

        $blockedSuffixes = array_map('strtolower', (array) config('billing.blocked_return_host_suffixes', ['example', 'invalid', 'test']));
        $tld = strtolower(Str::afterLast($host, '.'));

        return ! in_array($tld, $blockedSuffixes, true);
    }
}
