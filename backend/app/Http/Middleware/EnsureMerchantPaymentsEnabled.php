<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;

class EnsureMerchantPaymentsEnabled
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();

        if ($user?->is_platform_admin) {
            return $next($request);
        }

        /** @var Organization|null $organization */
        $organization = $request->attributes->get('organization');

        if (! $organization) {
            $organizationId = $request->attributes->getInt('organization_id');
            $organization = Organization::query()->find($organizationId);
        }

        if (! $organization) {
            return response()->json([
                'message' => 'Organization context is required.',
                'error_code' => 'organization_not_resolved',
            ], 422);
        }

        if ($organization->onboarding_status !== 'completed') {
            return response()->json([
                'message' => 'Payments are not enabled for this merchant yet. Complete onboarding and KYC approval first.',
                'error_code' => 'merchant_payments_not_enabled',
                'organization_id' => $organization->id,
                'onboarding_status' => $organization->onboarding_status,
            ], 403);
        }

        return $next($request);
    }
}

