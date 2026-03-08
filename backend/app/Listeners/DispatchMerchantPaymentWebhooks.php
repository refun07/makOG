<?php

namespace App\Listeners;

use App\Events\PaymentStatusChanged;
use App\Services\Webhooks\MerchantWebhookService;

class DispatchMerchantPaymentWebhooks
{
    public function __construct(private readonly MerchantWebhookService $webhookService)
    {
    }

    public function handle(PaymentStatusChanged $event): void
    {
        $transaction = $event->transaction->loadMissing('invoice', 'subscription');

        if ($event->toStatus === 'succeeded') {
            $this->webhookService->queueEvent($transaction->organization_id, 'payment.succeeded', [
                'transaction_reference' => $transaction->transaction_reference,
                'status' => $transaction->status,
                'amount' => $transaction->amount,
                'currency' => $transaction->currency,
                'invoice_id' => $transaction->invoice_id,
                'subscription_id' => $transaction->subscription_id,
            ]);

            if ($transaction->invoice_id) {
                $this->webhookService->queueEvent($transaction->organization_id, 'invoice.paid', [
                    'invoice_id' => $transaction->invoice_id,
                    'transaction_reference' => $transaction->transaction_reference,
                ]);
            }

            if ($transaction->subscription_id) {
                $this->webhookService->queueEvent($transaction->organization_id, 'subscription.renewed', [
                    'subscription_id' => $transaction->subscription_id,
                    'transaction_reference' => $transaction->transaction_reference,
                ]);
            }

            return;
        }

        if (in_array($event->toStatus, ['failed', 'canceled'], true)) {
            $this->webhookService->queueEvent($transaction->organization_id, 'payment.failed', [
                'transaction_reference' => $transaction->transaction_reference,
                'status' => $transaction->status,
                'invoice_id' => $transaction->invoice_id,
                'subscription_id' => $transaction->subscription_id,
            ]);

            if ($transaction->invoice_id) {
                $this->webhookService->queueEvent($transaction->organization_id, 'invoice.payment_failed', [
                    'invoice_id' => $transaction->invoice_id,
                    'transaction_reference' => $transaction->transaction_reference,
                ]);
            }
        }
    }
}
