<?php

namespace App\Services\Billing;

use App\Models\CheckoutSession;
use App\Models\PaymentLink;
use App\Models\Transaction;
use App\Services\Gateway\PaymentGatewayManager;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function __construct(private readonly PaymentGatewayManager $gatewayManager)
    {
    }

    public function createCheckout(PaymentLink $paymentLink, ?string $idempotencyKey = null): array
    {
        return DB::transaction(function () use ($paymentLink, $idempotencyKey): array {
            $transaction = Transaction::query()->create([
                'organization_id' => $paymentLink->organization_id,
                'customer_id' => $paymentLink->customer_id,
                'invoice_id' => $paymentLink->invoice_id,
                'subscription_id' => $paymentLink->invoice?->subscription_id,
                'payment_link_id' => $paymentLink->id,
                'transaction_reference' => 'TXN-'.strtoupper(str()->random(14)),
                'gateway_name' => 'sslcommerz',
                'status' => 'pending',
                'currency' => $paymentLink->currency,
                'amount' => $paymentLink->amount,
                'idempotency_key' => $idempotencyKey,
            ]);

            $checkoutSession = CheckoutSession::query()->create([
                'organization_id' => $paymentLink->organization_id,
                'payment_link_id' => $paymentLink->id,
                'transaction_id' => $transaction->id,
                'session_token' => strtolower(str()->random(40)),
                'gateway_name' => 'sslcommerz',
                'status' => 'created',
                'expires_at' => now()->addMinutes(30),
            ]);

            $transaction->update(['checkout_session_id' => $checkoutSession->id]);

            $gateway = $this->gatewayManager->gateway('sslcommerz');
            $gatewayResponse = $gateway->createCheckoutSession($transaction->refresh(), [
                'checkout_token' => $checkoutSession->session_token,
                'success_url' => route('payments.ssl.success'),
                'fail_url' => route('payments.ssl.fail'),
                'cancel_url' => route('payments.ssl.cancel'),
                'ipn_url' => route('payments.ssl.ipn'),
                'product_name' => $paymentLink->title,
                'customer_name' => $paymentLink->customer?->name,
                'customer_email' => $paymentLink->customer?->email,
                'customer_phone' => $paymentLink->customer?->phone,
            ]);

            $redirectUrl = $gatewayResponse['redirect_url'] ?? null;

            $checkoutSession->update([
                'status' => filled($redirectUrl) ? 'initiated' : 'failed',
                'gateway_session_id' => $gatewayResponse['gateway_session_id'] ?? null,
                'redirect_url' => $redirectUrl,
                'payload' => $gatewayResponse['payload'] ?? null,
            ]);

            if (blank($redirectUrl)) {
                $transaction->update([
                    'status' => 'failed',
                    'failed_at' => now(),
                    'finalized_at' => now(),
                    'meta' => [
                        'checkout_init_error' => $gatewayResponse['error_message'] ?? 'Gateway redirect URL missing.',
                        'checkout_session_id' => $checkoutSession->id,
                    ],
                ]);
            }

            return [
                'transaction' => $transaction->refresh(),
                'checkout_session' => $checkoutSession->refresh(),
                'redirect_url' => $checkoutSession->redirect_url,
                'error_message' => $gatewayResponse['error_message'] ?? null,
            ];
        });
    }
}
