<?php

namespace Tests\Feature\Billing;

use App\Models\Organization;
use App\Models\MerchantKycProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_merchant_can_complete_first_time_onboarding_and_create_organization(): void
    {
        $user = User::factory()->create([
            'is_platform_admin' => false,
        ]);

        $this->actingAs($user)->postJson('/api/dashboard/onboarding/complete', [
            'organization_name' => 'Acme BD',
            'business_name' => 'Acme Bangladesh Ltd.',
            'contact_name' => 'Owner Name',
            'contact_email' => 'owner@acme.test',
            'contact_phone' => '01711001100',
            'business_address' => 'Dhaka',
            'timezone' => 'Asia/Dhaka',
            'default_currency' => 'BDT',
            'kyc' => [
                'business_type' => 'private_limited',
                'business_category' => 'saas',
                'trade_license_number' => 'TL-ACME-001',
                'tin_number' => 'TIN-ACME-001',
                'national_id_number' => 'NID-ACME-001',
                'authorized_signatory_name' => 'Owner Name',
                'authorized_signatory_designation' => 'Director',
                'authorized_signatory_nid' => 'NID-SIGN-ACME-001',
                'bank_account_name' => 'Acme Bangladesh Ltd.',
                'bank_account_number' => '123456789',
                'bank_name' => 'City Bank',
                'bank_branch' => 'Dhaka Main',
                'settlement_mobile' => '01711001100',
                'estimated_monthly_volume' => 100000,
                'expected_avg_ticket_size' => 1000,
                'website_or_social_url' => 'https://acme.example.com',
                'documents' => [
                    'trade_license_url' => 'https://docs.example.com/trade-license.pdf',
                    'tin_certificate_url' => 'https://docs.example.com/tin.pdf',
                    'signatory_nid_front_url' => 'https://docs.example.com/nid-front.jpg',
                    'signatory_nid_back_url' => 'https://docs.example.com/nid-back.jpg',
                    'bank_statement_url' => 'https://docs.example.com/bank.pdf',
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.created_new_organization', true)
            ->assertJsonPath('data.organization.name', 'Acme BD')
            ->assertJsonPath('data.organization.onboarding_status', 'kyc_pending');

        $organization = Organization::query()->where('name', 'Acme BD')->firstOrFail();
        $kycProfile = MerchantKycProfile::query()->where('organization_id', $organization->id)->first();

        $this->assertNull($organization->onboarding_completed_at);
        $this->assertTrue($organization->use_provider_gateway_fee);
        $this->assertNotNull($kycProfile);
        $this->assertSame('pending', $kycProfile?->verification_status);
        $this->assertDatabaseHas('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'role' => 'owner',
        ]);
    }

    public function test_platform_admin_can_onboard_merchant_with_commission_rates(): void
    {
        $admin = User::factory()->create([
            'is_platform_admin' => true,
        ]);

        $this->actingAs($admin)->postJson('/api/dashboard/admin/merchants', [
            'organization_name' => 'Merchant One',
            'owner_name' => 'Merchant Owner',
            'owner_email' => 'merchant-owner@example.test',
            'owner_password' => 'strong-password',
            'platform_fee_percent' => 3.75,
            'gateway_fee_percent' => 1.40,
            'use_provider_gateway_fee' => false,
            'contact_name' => 'Merchant Owner',
            'contact_email' => 'merchant-owner@example.test',
        ])->assertCreated()
            ->assertJsonPath('data.merchant.platform_fee_percent', '3.75')
            ->assertJsonPath('data.merchant.gateway_fee_percent', '1.40')
            ->assertJsonPath('data.merchant.use_provider_gateway_fee', false)
            ->assertJsonPath('data.merchant.onboarding_status', 'completed');

        $organization = Organization::query()->where('name', 'Merchant One')->firstOrFail();

        $this->assertSame('3.75', (string) $organization->platform_fee_percent);
        $this->assertSame('1.40', (string) $organization->gateway_fee_percent);
        $this->assertFalse($organization->use_provider_gateway_fee);
        $this->assertNotNull($organization->onboarding_completed_at);
    }

    public function test_platform_admin_can_review_merchant_kyc_and_complete_onboarding(): void
    {
        $admin = User::factory()->create([
            'is_platform_admin' => true,
        ]);

        $merchant = User::factory()->create([
            'is_platform_admin' => false,
        ]);

        $organization = Organization::factory()->create([
            'onboarding_status' => 'kyc_pending',
            'onboarding_completed_at' => null,
        ]);
        $organization->users()->attach($merchant->id, ['role' => 'owner']);

        MerchantKycProfile::query()->create([
            'organization_id' => $organization->id,
            'verification_status' => 'pending',
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin)->patchJson("/api/dashboard/admin/merchants/{$organization->id}", [
            'kyc_verification_status' => 'approved',
        ])->assertOk()
            ->assertJsonPath('data.kyc_profile.verification_status', 'approved')
            ->assertJsonPath('data.onboarding_status', 'completed');

        $organization->refresh();
        $kycProfile = MerchantKycProfile::query()->where('organization_id', $organization->id)->firstOrFail();

        $this->assertSame('completed', $organization->onboarding_status);
        $this->assertNotNull($organization->onboarding_completed_at);
        $this->assertSame('approved', $kycProfile->verification_status);
        $this->assertNotNull($kycProfile->reviewed_at);
        $this->assertSame($admin->id, $kycProfile->reviewed_by);
    }

    public function test_onboarding_status_resolves_active_merchant_organization_from_header(): void
    {
        $merchant = User::factory()->create([
            'is_platform_admin' => false,
        ]);

        $firstOrganization = Organization::factory()->create([
            'onboarding_status' => 'completed',
        ]);
        $firstOrganization->users()->attach($merchant->id, ['role' => 'owner']);

        MerchantKycProfile::query()->create([
            'organization_id' => $firstOrganization->id,
            'verification_status' => 'approved',
            'submitted_at' => now(),
            'reviewed_at' => now(),
        ]);

        $secondOrganization = Organization::factory()->create([
            'onboarding_status' => 'kyc_pending',
        ]);
        $secondOrganization->users()->attach($merchant->id, ['role' => 'owner']);

        MerchantKycProfile::query()->create([
            'organization_id' => $secondOrganization->id,
            'verification_status' => 'pending',
            'submitted_at' => now(),
        ]);

        $this->actingAs($merchant)->getJson('/api/dashboard/onboarding/status')
            ->assertOk()
            ->assertJsonPath('data.organization.id', $firstOrganization->id)
            ->assertJsonPath('data.organization.onboarding_status', 'completed');

        $this->actingAs($merchant)->getJson('/api/dashboard/onboarding/status', [
            'X-Organization-ID' => $secondOrganization->id,
        ])->assertOk()
            ->assertJsonPath('data.organization.id', $secondOrganization->id)
            ->assertJsonPath('data.organization.onboarding_status', 'kyc_pending');

        $otherOrganization = Organization::factory()->create([
            'onboarding_status' => 'rejected',
        ]);

        $this->actingAs($merchant)->getJson('/api/dashboard/onboarding/status', [
            'X-Organization-ID' => $otherOrganization->id,
        ])->assertOk()
            ->assertJsonPath('data.organization.id', $firstOrganization->id);
    }
}
