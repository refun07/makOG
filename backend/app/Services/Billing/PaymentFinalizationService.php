<?php

namespace App\Services\Billing;

use App\Events\PaymentStatusChanged;
use App\Models\GatewayCallback;
use App\Models\GatewayIpnLog;
use App\Models\Transaction;
use App\Services\Audit\AuditLogService;
use App\Services\Gateway\PaymentGatewayManager;
use Illuminate\Support\Facades\DB;

class PaymentFinalizationService
{
    public function __construct(
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly InvoiceService $invoiceService,
        private readonly SubscriptionService $subscriptionService,
        private readonly FeeResolverService $feeResolverService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function process(string $callbackType, array $payload): ?Transaction
    {
        $externalEventId = $this->resolveExternalEventId($callbackType, $payload);

        $callback = GatewayCallback::query()->firstOrCreate(
            ['external_event_id' => $externalEventId],
            [
                'gateway_name' => 'sslcommerz',
                'callback_type' => $callbackType,
                'payload' => $payload,
                'processing_status' => 'pending',
            ]
        );

        if (! $callback->wasRecentlyCreated && in_array($callback->processing_status, ['processed', 'ignored'], true)) {
            return $callback->transaction;
        }

        $transactionReference = $this->resolveTransactionReference($payload);

        if (! $transactionReference) {
            $callback->update([
                'processing_status' => 'failed',
                'error_message' => 'Transaction reference missing in callback payload.',
                'payload' => $payload,
            ]);

            return null;
        }

        $gateway = $this->gatewayManager->gateway('sslcommerz');
        $verification = $gateway->verifyPayment(array_merge($payload, ['callback_type' => $callbackType]));

        if ($callbackType === 'ipn') {
            GatewayIpnLog::query()->create([
                'gateway_name' => 'sslcommerz',
                'verification_status' => $verification['verified'] ? 'verified' : 'failed',
                'payload' => $payload,
                'received_at' => now(),
                'processed_at' => now(),
            ]);
        }

        return DB::transaction(function () use ($callback, $callbackType, $payload, $transactionReference, $verification): ?Transaction {
            $transaction = Transaction::query()
                ->where('transaction_reference', $transactionReference)
                ->lockForUpdate()
                ->first();

            if (! $transaction) {
                $callback->update([
                    'processing_status' => 'failed',
                    'error_message' => 'Transaction not found.',
                    'payload' => $payload,
                ]);

                return null;
            }

            $callback->update([
                'organization_id' => $transaction->organization_id,
                'transaction_id' => $transaction->id,
                'payload' => $payload,
            ]);

            if ($transaction->finalized_at !== null) {
                $callback->update([
                    'processing_status' => 'ignored',
                    'processed_at' => now(),
                    'is_verified' => (bool) $verification['verified'],
                ]);

                return $transaction;
            }

            $fromStatus = $transaction->status;
            $toStatus = $this->resolveTargetStatus($callbackType, (bool) ($verification['verified'] ?? false));
            $gatewayReference = $verification['gateway_reference'] ?? $payload['val_id'] ?? $payload['bank_tran_id'] ?? null;

            $feeRates = $this->feeResolverService->resolve($transaction);
            $platformFeePercent = (float) $feeRates['platform_fee_percent'];
            $gatewayFeePercent = (float) $feeRates['gateway_fee_percent'];
            $platformFee = round(((float) $transaction->amount * $platformFeePercent) / 100, 2);
            $gatewayFee = round(((float) $transaction->amount * $gatewayFeePercent) / 100, 2);
            $netAmount = round((float) $transaction->amount - $platformFee - $gatewayFee, 2);

            $transaction->update([
                'status' => $toStatus,
                'gateway_reference' => $gatewayReference,
                'platform_fee' => $platformFee,
                'gateway_fee' => $gatewayFee,
                'net_amount' => $netAmount,
                'paid_at' => $toStatus === 'succeeded' ? now() : null,
                'failed_at' => in_array($toStatus, ['failed', 'canceled'], true) ? now() : null,
                'finalized_at' => now(),
                'meta' => [
                    'callback_type' => $callbackType,
                    'verification' => $verification,
                    'fee_rates' => $feeRates,
                ],
            ]);

            $transaction->checkoutSession?->update([
                'status' => match ($toStatus) {
                    'succeeded' => 'completed',
                    'canceled' => 'canceled',
                    default => 'failed',
                },
            ]);

            if ($transaction->paymentLink) {
                $transaction->paymentLink->update([
                    'status' => $toStatus === 'succeeded' ? 'paid' : $transaction->paymentLink->status,
                ]);
            }

            if ($transaction->invoice) {
                if ($toStatus === 'succeeded') {
                    $this->invoiceService->markPaid($transaction->invoice);
                } elseif ($toStatus === 'failed') {
                    $this->invoiceService->markPaymentFailed($transaction->invoice);
                }
            }

            if ($transaction->subscription) {
                if ($toStatus === 'succeeded') {
                    $this->subscriptionService->handleSuccessfulPayment($transaction->subscription);
                } elseif (in_array($toStatus, ['failed', 'canceled'], true)) {
                    $this->subscriptionService->handleFailedPayment($transaction->subscription);
                }
            }

            $callback->update([
                'is_verified' => (bool) ($verification['verified'] ?? false),
                'processing_status' => 'processed',
                'processed_at' => now(),
                'error_message' => null,
            ]);

            $this->auditLogService->log([
                'organization_id' => $transaction->organization_id,
                'actor_type' => 'gateway',
                'actor_id' => 'sslcommerz',
                'action' => 'payment.callback_processed',
                'resource_type' => 'transaction',
                'resource_id' => (string) $transaction->id,
                'context' => [
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'callback_type' => $callbackType,
                    'gateway_reference' => $gatewayReference,
                ],
            ]);

            event(new PaymentStatusChanged(
                transaction: $transaction->refresh(),
                fromStatus: $fromStatus,
                toStatus: $toStatus,
                callbackType: $callbackType,
                payload: $payload,
            ));

            return $transaction->refresh();
        });
    }

    private function resolveExternalEventId(string $callbackType, array $payload): string
    {
        $raw = $payload['val_id']
            ?? $payload['bank_tran_id']
            ?? $payload['tran_id']
            ?? $payload['transaction_reference']
            ?? sha1(json_encode($payload));

        return sprintf('sslcommerz:%s:%s', $callbackType, (string) $raw);
    }

    private function resolveTransactionReference(array $payload): ?string
    {
        return $payload['tran_id']
            ?? $payload['transaction_reference']
            ?? $payload['value_a']
            ?? null;
    }

    private function resolveTargetStatus(string $callbackType, bool $verified): string
    {
        if ($callbackType === 'cancel') {
            return 'canceled';
        }

        if ($callbackType === 'fail') {
            return 'failed';
        }

        if (in_array($callbackType, ['success', 'ipn'], true)) {
            return $verified ? 'succeeded' : 'failed';
        }

        return 'failed';
    }
}
