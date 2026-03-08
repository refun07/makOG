<?php

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Models\PaymentLink;
use App\Services\Billing\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\View\View;

class HostedCheckoutController extends Controller
{
    public function __construct(private readonly CheckoutService $checkoutService)
    {
    }

    public function show(string $token): View
    {
        $paymentLink = PaymentLink::query()->where('token', $token)->firstOrFail();

        abort_if($paymentLink->status !== 'active', 410, 'Payment link is no longer active.');

        if ($paymentLink->expires_at && $paymentLink->expires_at->isPast()) {
            abort(410, 'Payment link expired.');
        }

        return view('checkout.show', [
            'paymentLink' => $paymentLink,
        ]);
    }

    public function start(Request $request, string $token): RedirectResponse|Response
    {
        $paymentLink = PaymentLink::query()->where('token', $token)->firstOrFail();

        abort_if($paymentLink->status !== 'active', 410, 'Payment link is no longer active.');

        $result = $this->checkoutService->createCheckout(
            paymentLink: $paymentLink,
            idempotencyKey: $request->header('Idempotency-Key')
        );

        if (blank($result['redirect_url'] ?? null)) {
            return response()->view('checkout.gateway-error', [
                'paymentLink' => $paymentLink,
                'errorMessage' => $result['error_message'] ?? 'Gateway initialization failed.',
                'suggestion' => 'Verify SSLCommerz sandbox store credentials and store activation status.',
            ], 502);
        }

        return redirect()->away($result['redirect_url']);
    }
}
