<?php

namespace App\Http\Controllers\Api\V1\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function status(Request $request): JsonResponse
    {
        $organizationId = $this->organizationId($request);

        $organization = Organization::query()
            ->withCount([
                'merchantApiKeys as active_api_key_count' => fn ($query) => $query
                    ->whereNull('revoked_at')
                    ->where(function ($inner): void {
                        $inner->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    }),
                'webhookEndpoints as active_webhook_count' => fn ($query) => $query->where('status', 'active'),
            ])
            ->with('kycProfile')
            ->findOrFail($organizationId);

        $paymentsEnabled = $organization->onboarding_status === 'completed';

        return response()->json([
            'data' => [
                'organization' => [
                    'id' => $organization->id,
                    'name' => $organization->name,
                    'slug' => $organization->slug,
                    'status' => $organization->status,
                    'onboarding_status' => $organization->onboarding_status,
                    'kyc_status' => $organization->kycProfile?->verification_status ?? ($paymentsEnabled ? 'approved' : 'pending'),
                ],
                'payments_enabled' => $paymentsEnabled,
                'activation' => [
                    'active_api_key_count' => (int) $organization->active_api_key_count,
                    'active_webhook_count' => (int) $organization->active_webhook_count,
                    'next_action' => $paymentsEnabled
                        ? 'Create payment links or subscriptions via merchant API.'
                        : 'Complete merchant onboarding and KYC approval in dashboard.',
                ],
                'auth' => [
                    'accepted_headers' => [
                        'Authorization: Bearer <MERCHANT_SECRET_KEY>',
                        'X-API-Key: <MERCHANT_SECRET_KEY>',
                    ],
                    'authenticated_key_prefix' => $request->attributes->get('merchant_api_key_prefix'),
                ],
            ],
        ]);
    }
}

