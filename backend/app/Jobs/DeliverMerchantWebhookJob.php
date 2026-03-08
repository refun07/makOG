<?php

namespace App\Jobs;

use App\Models\MerchantWebhookDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Throwable;

class DeliverMerchantWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly int $deliveryId)
    {
    }

    public function handle(): void
    {
        $delivery = MerchantWebhookDelivery::query()->with('endpoint')->find($this->deliveryId);

        if (! $delivery || ! $delivery->endpoint || $delivery->status === 'succeeded') {
            return;
        }

        $timestamp = (string) now()->timestamp;
        $signature = hash_hmac('sha256', $timestamp.'.'.json_encode($delivery->payload), $delivery->endpoint->signing_secret);
        $headers = [
            'Content-Type' => 'application/json',
            'X-Webhook-Event' => $delivery->event_name,
            'X-Webhook-Id' => $delivery->event_id,
            'X-Webhook-Timestamp' => $timestamp,
            'X-Webhook-Signature' => $signature,
        ];

        try {
            $response = Http::timeout(10)
                ->withHeaders($headers)
                ->post($delivery->endpoint->url, $delivery->payload);
        } catch (Throwable $exception) {
            $this->markForRetryOrFailure(
                $delivery,
                responseStatus: null,
                responseBody: $exception->getMessage(),
                headers: $headers
            );

            return;
        }

        if ($response->successful()) {
            $delivery->update([
                'status' => 'succeeded',
                'response_status' => $response->status(),
                'response_body' => $response->body(),
                'delivered_at' => now(),
                'next_retry_at' => null,
                'request_headers' => $headers,
            ]);

            return;
        }

        $this->markForRetryOrFailure(
            $delivery,
            responseStatus: $response->status(),
            responseBody: $response->body(),
            headers: $headers
        );
    }

    private function markForRetryOrFailure(MerchantWebhookDelivery $delivery, ?int $responseStatus, string $responseBody, array $headers): void
    {
        $maxAttempts = (int) config('billing.webhook_max_attempts', 5);
        $nextAttempt = $delivery->attempt + 1;
        $retryDelayMinutes = match (true) {
            $nextAttempt <= 2 => 1,
            $nextAttempt <= 4 => 5,
            default => 15,
        };

        $delivery->update([
            'status' => $nextAttempt > $maxAttempts ? 'failed' : 'pending',
            'attempt' => $nextAttempt,
            'response_status' => $responseStatus,
            'response_body' => $responseBody,
            'next_retry_at' => $nextAttempt > $maxAttempts ? null : now()->addMinutes($retryDelayMinutes),
            'request_headers' => $headers,
        ]);
    }
}
