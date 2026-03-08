<?php

namespace Tests\Feature\Billing;

use App\Models\GatewayAccount;
use App\Models\GatewayCallback;
use App\Models\Transaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Billing\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class PaymentCallbackTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    public function test_success_callback_verifies_and_updates_states(): void
    {
        $context = $this->createBillingContext();
        $transaction = $context['transaction'];

        $this->post('/payments/sslcommerz/success', [
            'tran_id' => $transaction->transaction_reference,
            'val_id' => 'VAL-001',
            'status' => 'VALID',
            'mock_status' => 'VALID',
        ])->assertStatus(200);

        $transaction->refresh();
        $context['invoice']->refresh();
        $context['subscription']->refresh();

        $this->assertSame('succeeded', $transaction->status);
        $this->assertSame('paid', $context['invoice']->status);
        $this->assertSame('active', $context['subscription']->status);

        $this->assertDatabaseHas('gateway_callbacks', [
            'transaction_id' => $transaction->id,
            'callback_type' => 'success',
            'processing_status' => 'processed',
            'is_verified' => true,
        ]);
    }

    public function test_duplicate_callback_is_idempotent(): void
    {
        $context = $this->createBillingContext();
        $transaction = $context['transaction'];

        $payload = [
            'tran_id' => $transaction->transaction_reference,
            'val_id' => 'VAL-DUP-1',
            'status' => 'VALID',
            'mock_status' => 'VALID',
        ];

        $this->post('/payments/sslcommerz/success', $payload)->assertStatus(200);
        $this->post('/payments/sslcommerz/success', $payload)->assertStatus(200);

        $this->assertSame('succeeded', $transaction->fresh()->status);
        $this->assertSame(1, GatewayCallback::query()->count());
        $this->assertDatabaseCount('merchant_ledgers', 1);
    }

    public function test_failure_callback_moves_subscription_to_past_due(): void
    {
        $context = $this->createBillingContext();
        $transaction = $context['transaction'];

        $this->post('/payments/sslcommerz/fail', [
            'tran_id' => $transaction->transaction_reference,
            'status' => 'FAILED',
            'mock_status' => 'FAILED',
        ])->assertStatus(200);

        $this->assertSame('failed', $transaction->fresh()->status);
        $this->assertSame('past_due', $context['invoice']->fresh()->status);
        $this->assertSame('past_due', $context['subscription']->fresh()->status);
    }

    public function test_ipn_endpoint_processes_and_returns_json(): void
    {
        $context = $this->createBillingContext();
        $transaction = $context['transaction'];

        $this->postJson('/payments/sslcommerz/ipn', [
            'tran_id' => $transaction->transaction_reference,
            'val_id' => 'VAL-IPN-1',
            'status' => 'VALID',
            'mock_status' => 'VALID',
        ])->assertOk()->assertJson([
            'message' => 'IPN processed',
            'status' => 'succeeded',
        ]);

        $this->assertSame('succeeded', Transaction::query()->findOrFail($transaction->id)->status);
    }

    public function test_success_callback_does_not_fail_when_queue_backend_is_unavailable(): void
    {
        config([
            'queue.default' => 'redis',
            'database.redis.default.host' => '127.0.0.1',
            'database.redis.default.port' => '6399',
        ]);

        $context = $this->createBillingContext();
        $transaction = $context['transaction'];

        $this->post('/payments/sslcommerz/success', [
            'tran_id' => $transaction->transaction_reference,
            'val_id' => 'VAL-QUEUE-DOWN',
            'status' => 'VALID',
            'mock_status' => 'VALID',
        ])->assertStatus(200);

        $this->assertSame('succeeded', $transaction->fresh()->status);
    }

    public function test_success_callback_skips_placeholder_merchant_redirect_and_shows_platform_success_page(): void
    {
        $context = $this->createBillingContext();
        $context['organization']->update([
            'success_return_url' => 'https://merchant.example/success',
        ]);

        $transaction = $context['transaction'];

        $this->post('/payments/sslcommerz/success', [
            'tran_id' => $transaction->transaction_reference,
            'val_id' => 'VAL-SKIP-REDIRECT',
            'status' => 'VALID',
            'mock_status' => 'VALID',
        ])->assertOk()
            ->assertSee('Payment completed successfully')
            ->assertSee('Merchant return URL was skipped');
    }

    public function test_success_callback_redirects_to_valid_merchant_url(): void
    {
        $context = $this->createBillingContext();
        $context['organization']->update([
            'success_return_url' => 'https://merchant.makapp.xyz/success',
        ]);

        $transaction = $context['transaction'];

        $response = $this->post('/payments/sslcommerz/success', [
            'tran_id' => $transaction->transaction_reference,
            'val_id' => 'VAL-REDIRECT-OK',
            'status' => 'VALID',
            'mock_status' => 'VALID',
        ]);

        $response->assertStatus(302);
        $location = (string) $response->headers->get('Location');

        $this->assertStringStartsWith('https://merchant.makapp.xyz/success?', $location);
        $this->assertStringContainsString('status=success', $location);
        $this->assertStringContainsString('transaction_reference='.$transaction->transaction_reference, $location);
    }

    public function test_success_callback_uses_organization_commission_rates(): void
    {
        $context = $this->createBillingContext();
        $context['organization']->update([
            'platform_fee_percent' => 7.50,
            'gateway_fee_percent' => 2.25,
            'use_provider_gateway_fee' => false,
        ]);

        $transaction = $context['transaction'];

        $this->post('/payments/sslcommerz/success', [
            'tran_id' => $transaction->transaction_reference,
            'val_id' => 'VAL-COMMISSION-ORG',
            'status' => 'VALID',
            'mock_status' => 'VALID',
        ])->assertStatus(200);

        $transaction->refresh();

        $this->assertSame('succeeded', $transaction->status);
        $this->assertSame('37.43', (string) $transaction->platform_fee);
        $this->assertSame('11.23', (string) $transaction->gateway_fee);
        $this->assertSame('450.34', (string) $transaction->net_amount);
        $this->assertSame(7.5, (float) ($transaction->meta['fee_rates']['platform_fee_percent'] ?? 0));
        $this->assertSame(2.25, (float) ($transaction->meta['fee_rates']['gateway_fee_percent'] ?? 0));
        $this->assertSame('merchant_override', (string) ($transaction->meta['fee_rates']['gateway_fee_source'] ?? ''));
    }

    public function test_success_callback_uses_provider_gateway_fee_when_enabled(): void
    {
        GatewayAccount::query()->create([
            'gateway_name' => 'sslcommerz',
            'account_label' => 'Provider',
            'mode' => 'sandbox',
            'is_active' => true,
            'config' => [
                'fees' => [
                    'gateway_fee_percent' => 3.33,
                    'settlement_delay_days' => 4,
                ],
            ],
        ]);

        $context = $this->createBillingContext();
        $context['organization']->update([
            'platform_fee_percent' => 4.00,
            'gateway_fee_percent' => 0.99,
            'use_provider_gateway_fee' => true,
        ]);

        $transaction = $context['transaction'];

        $this->post('/payments/sslcommerz/success', [
            'tran_id' => $transaction->transaction_reference,
            'val_id' => 'VAL-PROVIDER-FEE',
            'status' => 'VALID',
            'mock_status' => 'VALID',
        ])->assertStatus(200);

        $transaction->refresh();

        $this->assertSame('succeeded', $transaction->status);
        $this->assertSame('19.96', (string) $transaction->platform_fee);
        $this->assertSame('16.62', (string) $transaction->gateway_fee);
        $this->assertSame('462.42', (string) $transaction->net_amount);
        $this->assertSame(3.33, (float) ($transaction->meta['fee_rates']['gateway_fee_percent'] ?? 0));
        $this->assertSame('provider', (string) ($transaction->meta['fee_rates']['gateway_fee_source'] ?? ''));
        $this->assertSame(4, (int) ($transaction->meta['fee_rates']['settlement_delay_days'] ?? 0));
    }

    public function test_success_callback_with_failed_verification_uses_failure_redirect_and_status(): void
    {
        $context = $this->createBillingContext();
        $context['organization']->update([
            'success_return_url' => 'https://merchant.makapp.xyz/success',
            'fail_return_url' => 'https://merchant.makapp.xyz/fail',
        ]);

        $transaction = $context['transaction'];

        $response = $this->post('/payments/sslcommerz/success', [
            'tran_id' => $transaction->transaction_reference,
            'val_id' => 'VAL-FAILED-VERIFY',
            'status' => 'FAILED',
            'mock_status' => 'FAILED',
        ]);

        $response->assertStatus(302);
        $location = (string) $response->headers->get('Location');

        $this->assertStringStartsWith('https://merchant.makapp.xyz/fail?', $location);
        $this->assertStringContainsString('status=fail', $location);
        $this->assertSame('failed', $transaction->fresh()->status);
    }

    public function test_success_callback_gracefully_handles_sslcommerz_validation_outage(): void
    {
        config([
            'services.sslcommerz.mock_mode' => false,
            'services.sslcommerz.store_id' => 'sandbox_store',
            'services.sslcommerz.store_password' => 'sandbox_password',
        ]);

        Http::fake(function () {
            throw new ConnectionException('SSLCommerz validation unavailable');
        });

        $context = $this->createBillingContext();
        $transaction = $context['transaction'];

        $this->post('/payments/sslcommerz/success', [
            'tran_id' => $transaction->transaction_reference,
            'val_id' => 'VAL-NETWORK-DOWN',
            'status' => 'VALID',
        ])->assertStatus(200)
            ->assertSee('Payment failed');

        $transaction->refresh();

        $this->assertSame('failed', $transaction->status);
        $this->assertSame('validation_exception', (string) ($transaction->meta['verification']['raw']['source'] ?? ''));
    }
}
