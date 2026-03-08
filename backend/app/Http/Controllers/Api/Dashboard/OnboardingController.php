<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Onboarding\CompleteOnboardingRequest;
use App\Http\Resources\MerchantKycProfileResource;
use App\Models\DunningRule;
use App\Models\MerchantKycProfile;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OnboardingController extends Controller
{
    public function status(Request $request): JsonResponse
    {
        $organization = $this->resolveOrganization($request)?->load('kycProfile');
        $onboardingRequired = ! $request->user()?->is_platform_admin
            && (! $organization || $organization->onboarding_status !== 'completed');

        return response()->json([
            'data' => [
                'onboarding_required' => $onboardingRequired,
                'organization' => $organization,
                'kyc_profile' => $organization?->kycProfile
                    ? new MerchantKycProfileResource($organization->kycProfile)
                    : null,
                'is_platform_admin' => (bool) $request->user()?->is_platform_admin,
            ],
        ]);
    }

    public function complete(CompleteOnboardingRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $organization = $this->resolveOrganization($request);
        $createdNewOrganization = false;

        if (! $organization) {
            if ($user?->is_platform_admin) {
                return response()->json([
                    'message' => 'Platform admins must use the admin merchant onboarding API.',
                ], 422);
            }

            if (blank($validated['organization_name'] ?? null)) {
                return response()->json([
                    'message' => 'organization_name is required for first-time onboarding.',
                ], 422);
            }

            $organization = Organization::query()->create([
                'name' => $validated['organization_name'],
                'business_name' => $validated['business_name'] ?? $validated['organization_name'],
                'status' => 'active',
                'default_currency' => strtoupper($validated['default_currency'] ?? 'BDT'),
                'timezone' => $validated['timezone'] ?? 'Asia/Dhaka',
                'contact_name' => $validated['contact_name'],
                'contact_email' => $validated['contact_email'],
                'contact_phone' => $validated['contact_phone'] ?? null,
                'website_url' => $validated['website_url'] ?? null,
                'business_address' => $validated['business_address'] ?? null,
                'success_return_url' => $validated['success_return_url'] ?? null,
                'fail_return_url' => $validated['fail_return_url'] ?? null,
                'cancel_return_url' => $validated['cancel_return_url'] ?? null,
                'platform_fee_percent' => config('billing.platform_fee_percent', 2.0),
                'gateway_fee_percent' => config('billing.gateway_fee_percent', 1.5),
                'use_provider_gateway_fee' => true,
                'onboarding_status' => 'pending',
                'onboarding_completed_at' => null,
            ]);

            $organization->users()->attach($user->id, ['role' => 'owner']);
            $this->ensureDefaultDunningRule($organization->id);
            $createdNewOrganization = true;
        } else {
            $isMember = $organization->users()->where('users.id', $user?->id)->exists();

            if (! $user?->is_platform_admin && ! $isMember) {
                return response()->json(['message' => 'Organization access denied.'], 403);
            }

            $updates = [
                'business_name' => $validated['business_name'] ?? $organization->business_name ?? $organization->name,
                'default_currency' => strtoupper($validated['default_currency'] ?? $organization->default_currency ?? 'BDT'),
                'timezone' => $validated['timezone'] ?? $organization->timezone ?? 'Asia/Dhaka',
                'contact_name' => $validated['contact_name'],
                'contact_email' => $validated['contact_email'],
                'contact_phone' => $validated['contact_phone'] ?? null,
                'website_url' => $validated['website_url'] ?? null,
                'business_address' => $validated['business_address'] ?? null,
                'success_return_url' => $validated['success_return_url'] ?? null,
                'fail_return_url' => $validated['fail_return_url'] ?? null,
                'cancel_return_url' => $validated['cancel_return_url'] ?? null,
            ];

            if ($user->is_platform_admin) {
                $updates['platform_fee_percent'] = (float) ($validated['platform_fee_percent'] ?? $organization->platform_fee_percent);
                $updates['gateway_fee_percent'] = (float) ($validated['gateway_fee_percent'] ?? $organization->gateway_fee_percent);
                $updates['use_provider_gateway_fee'] = (bool) ($validated['use_provider_gateway_fee'] ?? $organization->use_provider_gateway_fee);
                $updates['commission_notes'] = $validated['commission_notes'] ?? $organization->commission_notes;
                $updates['onboarding_status'] = 'completed';
                $updates['onboarding_completed_at'] = now();
            }

            $organization->update($updates);
        }

        if (! $user?->is_platform_admin) {
            $kycPayload = $validated['kyc'] ?? [];

            MerchantKycProfile::query()->updateOrCreate(
                ['organization_id' => $organization->id],
                [
                    'business_type' => $kycPayload['business_type'] ?? null,
                    'business_category' => $kycPayload['business_category'] ?? null,
                    'trade_license_number' => $kycPayload['trade_license_number'] ?? null,
                    'tin_number' => $kycPayload['tin_number'] ?? null,
                    'national_id_number' => $kycPayload['national_id_number'] ?? null,
                    'authorized_signatory_name' => $kycPayload['authorized_signatory_name'] ?? null,
                    'authorized_signatory_designation' => $kycPayload['authorized_signatory_designation'] ?? null,
                    'authorized_signatory_nid' => $kycPayload['authorized_signatory_nid'] ?? null,
                    'bank_account_name' => $kycPayload['bank_account_name'] ?? null,
                    'bank_account_number' => $kycPayload['bank_account_number'] ?? null,
                    'bank_name' => $kycPayload['bank_name'] ?? null,
                    'bank_branch' => $kycPayload['bank_branch'] ?? null,
                    'settlement_mobile' => $kycPayload['settlement_mobile'] ?? null,
                    'estimated_monthly_volume' => $kycPayload['estimated_monthly_volume'] ?? null,
                    'expected_avg_ticket_size' => $kycPayload['expected_avg_ticket_size'] ?? null,
                    'website_or_social_url' => $kycPayload['website_or_social_url'] ?? null,
                    'documents' => $kycPayload['documents'] ?? null,
                    'verification_status' => 'pending',
                    'submitted_at' => now(),
                    'reviewed_at' => null,
                    'reviewed_by' => null,
                    'rejection_reason' => null,
                ]
            );

            $organization->update([
                'onboarding_status' => 'kyc_pending',
                'onboarding_completed_at' => null,
            ]);
        }

        $organization = $organization->refresh()->load('kycProfile');

        $onboardingMessage = ! $user?->is_platform_admin
            ? 'KYC submitted successfully. Your account is pending platform review.'
            : 'Onboarding profile saved.';

        return response()->json([
            'data' => [
                'organization' => $organization,
                'kyc_profile' => $organization->kycProfile
                    ? new MerchantKycProfileResource($organization->kycProfile)
                    : null,
                'created_new_organization' => $createdNewOrganization,
                'api_key' => null,
                'message' => $onboardingMessage,
            ],
        ], $createdNewOrganization ? 201 : 200);
    }

    private function resolveOrganization(Request $request): ?Organization
    {
        $resolvedOrganization = $request->attributes->get('organization');

        if ($resolvedOrganization instanceof Organization) {
            return $resolvedOrganization;
        }

        $user = $request->user();
        if (! $user) {
            return null;
        }

        $headerOrganizationId = $request->header('X-Organization-ID');

        if ($headerOrganizationId) {
            $organization = Organization::query()->find((int) $headerOrganizationId);

            if ($organization && ($user->is_platform_admin || $organization->users()->where('users.id', $user->id)->exists())) {
                return $organization;
            }
        }

        return $user->organizations()
            ->orderBy('organizations.id')
            ->first();
    }

    private function ensureDefaultDunningRule(int $organizationId): void
    {
        DunningRule::query()->firstOrCreate(
            ['organization_id' => $organizationId],
            [
                'pre_due_days' => [3, 1],
                'failed_retry_intervals' => [1, 3, 5],
                'max_retry_attempts' => 3,
                'grace_period_days' => 3,
                'cancel_after_grace' => true,
            ]
        );
    }
}
