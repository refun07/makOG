<?php

namespace App\Http\Controllers\Api\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMerchantRequest;
use App\Http\Requests\Admin\UpdateMerchantRequest;
use App\Http\Resources\AdminMerchantResource;
use App\Models\DunningRule;
use App\Models\MerchantKycProfile;
use App\Models\Organization;
use App\Models\User;
use App\Services\Auth\MerchantApiKeyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MerchantController extends Controller
{
    public function __construct(private readonly MerchantApiKeyService $merchantApiKeyService)
    {
    }

    public function index(Request $request)
    {
        $query = Organization::query()
            ->with(['users', 'kycProfile'])
            ->withCount('transactions')
            ->withSum('transactions as total_gross_collected', 'amount')
            ->withSum('transactions as total_net_collected', 'net_amount');

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($onboardingStatus = $request->string('onboarding_status')->toString()) {
            $query->where('onboarding_status', $onboardingStatus);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('business_name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('contact_email', 'like', "%{$search}%");
            });
        }

        $perPage = min(200, max(1, $request->integer('per_page', 20)));

        return AdminMerchantResource::collection(
            $query->latest()->paginate($perPage)
        );
    }

    public function store(StoreMerchantRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $password = $validated['owner_password'] ?? Str::random(12);
        $passwordWasGenerated = ! isset($validated['owner_password']);

        $result = DB::transaction(function () use ($validated, $password, $request): array {
            $owner = User::query()->create([
                'name' => $validated['owner_name'],
                'email' => $validated['owner_email'],
                'password' => $password,
                'is_platform_admin' => false,
            ]);

            $organization = Organization::query()->create([
                'name' => $validated['organization_name'],
                'business_name' => $validated['business_name'] ?? $validated['organization_name'],
                'status' => 'active',
                'default_currency' => strtoupper($validated['default_currency'] ?? 'BDT'),
                'timezone' => $validated['timezone'] ?? 'Asia/Dhaka',
                'contact_name' => $validated['contact_name'] ?? $validated['owner_name'],
                'contact_email' => $validated['contact_email'] ?? $validated['owner_email'],
                'contact_phone' => $validated['contact_phone'] ?? null,
                'website_url' => $validated['website_url'] ?? null,
                'business_address' => $validated['business_address'] ?? null,
                'success_return_url' => $validated['success_return_url'] ?? null,
                'fail_return_url' => $validated['fail_return_url'] ?? null,
                'cancel_return_url' => $validated['cancel_return_url'] ?? null,
                'platform_fee_percent' => (float) $validated['platform_fee_percent'],
                'gateway_fee_percent' => (float) $validated['gateway_fee_percent'],
                'use_provider_gateway_fee' => (bool) ($validated['use_provider_gateway_fee'] ?? true),
                'onboarding_status' => 'completed',
                'onboarding_completed_at' => now(),
                'commission_notes' => $validated['commission_notes'] ?? null,
            ]);

            $organization->users()->attach($owner->id, ['role' => 'owner']);
            $organization->users()->syncWithoutDetaching([$request->user()->id => ['role' => 'admin']]);

            MerchantKycProfile::query()->create([
                'organization_id' => $organization->id,
                'authorized_signatory_name' => $validated['contact_name'] ?? $validated['owner_name'],
                'settlement_mobile' => $validated['contact_phone'] ?? null,
                'website_or_social_url' => $validated['website_url'] ?? null,
                'verification_status' => 'approved',
                'submitted_at' => now(),
                'reviewed_at' => now(),
                'reviewed_by' => $request->user()->id,
            ]);

            DunningRule::query()->firstOrCreate(
                ['organization_id' => $organization->id],
                [
                    'pre_due_days' => [3, 1],
                    'failed_retry_intervals' => [1, 3, 5],
                    'max_retry_attempts' => 3,
                    'grace_period_days' => 3,
                    'cancel_after_grace' => true,
                ]
            );

            [$apiKey, $secret] = $this->merchantApiKeyService->create(
                organizationId: $organization->id,
                name: 'Default Merchant Key',
                createdBy: $request->user()->id,
            );

            return [$organization, $owner, $apiKey, $secret];
        });

        [$organization, $owner, $apiKey, $secret] = $result;

        return response()->json([
            'data' => [
                'merchant' => new AdminMerchantResource($organization->load(['users', 'kycProfile'])->loadCount('transactions')),
                'owner' => [
                    'id' => $owner->id,
                    'name' => $owner->name,
                    'email' => $owner->email,
                    'password' => $passwordWasGenerated ? $password : null,
                ],
                'api_key' => [
                    'prefix' => $apiKey->key_prefix,
                    'secret' => $secret,
                ],
            ],
        ], 201);
    }

    public function update(UpdateMerchantRequest $request, Organization $organization): JsonResponse
    {
        $validated = $request->validated();
        $kycVerificationStatus = $validated['kyc_verification_status'] ?? null;
        $kycRejectionReason = $validated['kyc_rejection_reason'] ?? null;

        unset($validated['kyc_verification_status'], $validated['kyc_rejection_reason']);

        if (($validated['onboarding_status'] ?? null) === 'completed' && ! $organization->onboarding_completed_at) {
            $validated['onboarding_completed_at'] = now();
        }

        if ($kycVerificationStatus === 'rejected' && blank($kycRejectionReason)) {
            return response()->json([
                'message' => 'kyc_rejection_reason is required when rejecting merchant KYC.',
            ], 422);
        }

        DB::transaction(function () use ($organization, $validated, $kycVerificationStatus, $kycRejectionReason, $request): void {
            $organization->update($validated);

            if (! $kycVerificationStatus) {
                return;
            }

            $kycProfile = MerchantKycProfile::query()->firstOrCreate(
                ['organization_id' => $organization->id],
                ['submitted_at' => now()]
            );

            $kycProfile->update([
                'verification_status' => $kycVerificationStatus,
                'reviewed_at' => now(),
                'reviewed_by' => $request->user()->id,
                'rejection_reason' => $kycVerificationStatus === 'rejected' ? $kycRejectionReason : null,
            ]);

            if ($kycVerificationStatus === 'approved') {
                $organization->update([
                    'onboarding_status' => 'completed',
                    'onboarding_completed_at' => $organization->onboarding_completed_at ?? now(),
                ]);
            } elseif ($kycVerificationStatus === 'rejected') {
                $organization->update([
                    'onboarding_status' => 'rejected',
                    'onboarding_completed_at' => null,
                ]);
            } else {
                $organization->update([
                    'onboarding_status' => 'kyc_pending',
                    'onboarding_completed_at' => null,
                ]);
            }
        });

        return response()->json([
            'data' => new AdminMerchantResource(
                $organization->refresh()->load(['users', 'kycProfile'])->loadCount('transactions')
            ),
        ]);
    }
}
