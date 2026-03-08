<?php

namespace App\Services\Webhooks;

use App\Jobs\DeliverMerchantWebhookJob;
use App\Models\MerchantWebhookDelivery;
use App\Models\MerchantWebhookEndpoint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class MerchantWebhookService
{
    public function queueEvent(int $organizationId, string $eventName, array $payload): void
    {
        $endpoints = MerchantWebhookEndpoint::query()
            ->where('organization_id', $organizationId)
            ->where('status', 'active')
            ->get();

        foreach ($endpoints as $endpoint) {
            $events = $endpoint->events ?? [];

            if ($events !== [] && ! in_array($eventName, $events, true)) {
                continue;
            }

            $delivery = MerchantWebhookDelivery::query()->create([
                'organization_id' => $organizationId,
                'merchant_webhook_endpoint_id' => $endpoint->id,
                'event_id' => 'evt_'.Str::lower(Str::random(24)),
                'event_name' => $eventName,
                'payload' => $payload,
                'status' => 'pending',
                'attempt' => 1,
            ]);

            $this->dispatchDelivery($delivery->id);
        }
    }

    public function dispatchDelivery(int $deliveryId): void
    {
        $queue = (string) config('billing.webhook_queue', 'webhooks');

        try {
            DeliverMerchantWebhookJob::dispatch($deliveryId)->onQueue($queue);
        } catch (Throwable $exception) {
            Log::warning('Merchant webhook queue dispatch failed.', [
                'delivery_id' => $deliveryId,
                'queue' => $queue,
                'error' => $exception->getMessage(),
            ]);

            if (! (bool) config('billing.webhook_sync_fallback', true)) {
                $this->markForRetry($deliveryId, $exception->getMessage());

                return;
            }

            try {
                DeliverMerchantWebhookJob::dispatchSync($deliveryId);
            } catch (Throwable $syncException) {
                Log::error('Merchant webhook sync fallback failed.', [
                    'delivery_id' => $deliveryId,
                    'error' => $syncException->getMessage(),
                ]);

                $this->markForRetry($deliveryId, $syncException->getMessage());
            }
        }
    }

    private function markForRetry(int $deliveryId, string $error): void
    {
        $delaySeconds = max(30, (int) config('billing.webhook_dispatch_retry_delay_seconds', 60));

        $delivery = MerchantWebhookDelivery::query()->find($deliveryId);

        if (! $delivery || $delivery->status === 'succeeded') {
            return;
        }

        $delivery->update([
            'status' => 'pending',
            'next_retry_at' => now()->addSeconds($delaySeconds),
            'response_body' => Str::limit('Dispatch failed: '.$error, 60000),
        ]);
    }
}
