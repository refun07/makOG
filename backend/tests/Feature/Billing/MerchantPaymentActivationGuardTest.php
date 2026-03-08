<?php

namespace Tests\Feature\Billing;

use App\Models\Organization;
use App\Models\User;
use App\Services\Auth\MerchantApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerchantPaymentActivationGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_merchant_api_blocks_payment_link_creation_until_onboarding_completed(): void
    {
        $organization = Organization::factory()->create([
            'onboarding_status' => 'kyc_pending',
            'onboarding_completed_at' => null,
        ]);

        [, $secret] = app(MerchantApiKeyService::class)->create($organization->id, 'Merchant Integration Key');

        $this->withHeader('Authorization', 'Bearer '.$secret)
            ->postJson('/api/v1/merchant/payment-links', [
                'title' => 'One-time payment',
                'amount' => 1000,
                'currency' => 'BDT',
            ])
            ->assertForbidden()
            ->assertJsonPath('error_code', 'merchant_payments_not_enabled');

        $organization->update([
            'onboarding_status' => 'completed',
            'onboarding_completed_at' => now(),
        ]);

        $this->withHeader('Authorization', 'Bearer '.$secret)
            ->postJson('/api/v1/merchant/payment-links', [
                'title' => 'One-time payment',
                'amount' => 1000,
                'currency' => 'BDT',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'active');
    }

    public function test_dashboard_api_blocks_payment_link_creation_until_onboarding_completed(): void
    {
        $user = User::factory()->create();
        $organization = Organization::factory()->create([
            'onboarding_status' => 'pending',
            'onboarding_completed_at' => null,
        ]);
        $organization->users()->attach($user->id, ['role' => 'owner']);

        $this->actingAs($user)
            ->withHeader('X-Organization-ID', (string) $organization->id)
            ->postJson('/api/dashboard/payment-links', [
                'title' => 'Dashboard payment link',
                'amount' => 1500,
                'currency' => 'BDT',
            ])
            ->assertForbidden()
            ->assertJsonPath('error_code', 'merchant_payments_not_enabled');
    }

    public function test_merchant_account_status_endpoint_returns_activation_and_auth_details(): void
    {
        $organization = Organization::factory()->create([
            'onboarding_status' => 'completed',
            'onboarding_completed_at' => now(),
        ]);
        [$apiKey, $secret] = app(MerchantApiKeyService::class)->create($organization->id, 'Status Key');

        $this->withHeader('Authorization', 'Bearer '.$secret)
            ->getJson('/api/v1/merchant/account/status')
            ->assertOk()
            ->assertJsonPath('data.organization.id', $organization->id)
            ->assertJsonPath('data.payments_enabled', true)
            ->assertJsonPath('data.auth.authenticated_key_prefix', $apiKey->key_prefix);
    }
}

