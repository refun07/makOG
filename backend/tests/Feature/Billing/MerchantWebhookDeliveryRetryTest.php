<?php

namespace Tests\Feature\Billing;

use App\Jobs\DeliverMerchantWebhookJob;
use App\Models\MerchantWebhookDelivery;
use App\Models\MerchantWebhookEndpoint;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class MerchantWebhookDeliveryRetryTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_delivery_marks_pending_for_retry_on_failure(): void
    {
        Http::fake([
            '*' => Http::response(['error' => 'downstream unavailable'], 500),
        ]);

        $organization = Organization::factory()->create();
        $endpoint = MerchantWebhookEndpoint::query()->create([
            'organization_id' => $organization->id,
            'url' => 'https://merchant.example/webhooks',
            'status' => 'active',
            'signing_secret' => 'whsec_test',
            'events' => ['payment.succeeded'],
        ]);

        $delivery = MerchantWebhookDelivery::query()->create([
            'organization_id' => $organization->id,
            'merchant_webhook_endpoint_id' => $endpoint->id,
            'event_id' => 'evt_test_1',
            'event_name' => 'payment.succeeded',
            'payload' => ['foo' => 'bar'],
            'status' => 'pending',
            'attempt' => 1,
        ]);

        (new DeliverMerchantWebhookJob($delivery->id))->handle();

        $delivery->refresh();

        $this->assertSame('pending', $delivery->status);
        $this->assertSame(2, $delivery->attempt);
        $this->assertNotNull($delivery->next_retry_at);

        Queue::fake();
        $delivery->update(['next_retry_at' => now()->subMinute()]);

        $this->artisan('billing:retry-merchant-webhooks')->assertExitCode(0);
        Queue::assertPushed(DeliverMerchantWebhookJob::class);
    }

    public function test_webhook_delivery_marks_succeeded_on_2xx(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true], 200),
        ]);

        $organization = Organization::factory()->create();
        $endpoint = MerchantWebhookEndpoint::query()->create([
            'organization_id' => $organization->id,
            'url' => 'https://merchant.example/webhooks',
            'status' => 'active',
            'signing_secret' => 'whsec_test',
        ]);

        $delivery = MerchantWebhookDelivery::query()->create([
            'organization_id' => $organization->id,
            'merchant_webhook_endpoint_id' => $endpoint->id,
            'event_id' => 'evt_test_2',
            'event_name' => 'invoice.paid',
            'payload' => ['invoice_id' => 10],
            'status' => 'pending',
            'attempt' => 1,
        ]);

        (new DeliverMerchantWebhookJob($delivery->id))->handle();

        $delivery->refresh();

        $this->assertSame('succeeded', $delivery->status);
        $this->assertNotNull($delivery->delivered_at);
        $this->assertNull($delivery->next_retry_at);
    }

    public function test_webhook_delivery_marks_pending_for_retry_when_http_client_throws(): void
    {
        Http::fake(function (): void {
            throw new RuntimeException('Connection refused');
        });

        $organization = Organization::factory()->create();
        $endpoint = MerchantWebhookEndpoint::query()->create([
            'organization_id' => $organization->id,
            'url' => 'https://merchant.example/webhooks',
            'status' => 'active',
            'signing_secret' => 'whsec_test',
        ]);

        $delivery = MerchantWebhookDelivery::query()->create([
            'organization_id' => $organization->id,
            'merchant_webhook_endpoint_id' => $endpoint->id,
            'event_id' => 'evt_test_3',
            'event_name' => 'payment.succeeded',
            'payload' => ['foo' => 'bar'],
            'status' => 'pending',
            'attempt' => 1,
        ]);

        (new DeliverMerchantWebhookJob($delivery->id))->handle();

        $delivery->refresh();

        $this->assertSame('pending', $delivery->status);
        $this->assertSame(2, $delivery->attempt);
        $this->assertNotNull($delivery->next_retry_at);
        $this->assertStringContainsString('Connection refused', (string) $delivery->response_body);
    }
}
