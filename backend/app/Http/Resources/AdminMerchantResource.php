<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminMerchantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $owner = $this->users
            ?->first(fn ($user) => ($user->pivot?->role ?? null) === 'owner');

        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'business_name' => $this->business_name,
            'slug' => $this->slug,
            'status' => $this->status,
            'default_currency' => $this->default_currency,
            'timezone' => $this->timezone,
            'platform_fee_percent' => $this->platform_fee_percent,
            'gateway_fee_percent' => $this->gateway_fee_percent,
            'use_provider_gateway_fee' => $this->use_provider_gateway_fee,
            'onboarding_status' => $this->onboarding_status,
            'onboarding_completed_at' => $this->onboarding_completed_at,
            'contact_name' => $this->contact_name,
            'contact_email' => $this->contact_email,
            'contact_phone' => $this->contact_phone,
            'website_url' => $this->website_url,
            'business_address' => $this->business_address,
            'success_return_url' => $this->success_return_url,
            'fail_return_url' => $this->fail_return_url,
            'cancel_return_url' => $this->cancel_return_url,
            'commission_notes' => $this->commission_notes,
            'kyc_profile' => $this->whenLoaded('kycProfile', fn () => [
                'id' => $this->kycProfile?->id,
                'verification_status' => $this->kycProfile?->verification_status,
                'submitted_at' => $this->kycProfile?->submitted_at,
                'reviewed_at' => $this->kycProfile?->reviewed_at,
                'reviewed_by' => $this->kycProfile?->reviewed_by,
                'rejection_reason' => $this->kycProfile?->rejection_reason,
                'documents' => $this->kycProfile?->documents,
                'trade_license_number' => $this->kycProfile?->trade_license_number,
                'tin_number' => $this->kycProfile?->tin_number,
                'national_id_number' => $this->kycProfile?->national_id_number,
                'bank_name' => $this->kycProfile?->bank_name,
                'bank_account_number' => $this->kycProfile?->bank_account_number,
                'settlement_mobile' => $this->kycProfile?->settlement_mobile,
            ]),
            'owner' => $owner ? [
                'id' => $owner->id,
                'name' => $owner->name,
                'email' => $owner->email,
            ] : null,
            'transactions_count' => $this->whenCounted('transactions'),
            'total_gross_collected' => (float) ($this->total_gross_collected ?? 0),
            'total_net_collected' => (float) ($this->total_net_collected ?? 0),
            'created_at' => $this->created_at,
        ];
    }
}
