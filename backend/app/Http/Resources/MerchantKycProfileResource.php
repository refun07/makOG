<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MerchantKycProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organization_id' => $this->organization_id,
            'business_type' => $this->business_type,
            'business_category' => $this->business_category,
            'trade_license_number' => $this->trade_license_number,
            'tin_number' => $this->tin_number,
            'national_id_number' => $this->national_id_number,
            'authorized_signatory_name' => $this->authorized_signatory_name,
            'authorized_signatory_designation' => $this->authorized_signatory_designation,
            'authorized_signatory_nid' => $this->authorized_signatory_nid,
            'bank_account_name' => $this->bank_account_name,
            'bank_account_number' => $this->bank_account_number,
            'bank_name' => $this->bank_name,
            'bank_branch' => $this->bank_branch,
            'settlement_mobile' => $this->settlement_mobile,
            'estimated_monthly_volume' => $this->estimated_monthly_volume,
            'expected_avg_ticket_size' => $this->expected_avg_ticket_size,
            'website_or_social_url' => $this->website_or_social_url,
            'documents' => $this->documents,
            'verification_status' => $this->verification_status,
            'submitted_at' => $this->submitted_at,
            'reviewed_at' => $this->reviewed_at,
            'reviewed_by' => $this->reviewed_by,
            'rejection_reason' => $this->rejection_reason,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

