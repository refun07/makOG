<?php

namespace App\Http\Requests\Onboarding;

use App\Rules\ValidMerchantReturnUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteOnboardingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $requiresKyc = ! $this->user()?->is_platform_admin;

        return [
            'organization_name' => ['nullable', 'string', 'max:255'],
            'business_name' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['required', 'string', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'website_url' => ['nullable', 'url', 'max:500'],
            'business_address' => ['nullable', 'string', 'max:1000'],
            'success_return_url' => ['nullable', 'url', 'max:500', new ValidMerchantReturnUrl],
            'fail_return_url' => ['nullable', 'url', 'max:500', new ValidMerchantReturnUrl],
            'cancel_return_url' => ['nullable', 'url', 'max:500', new ValidMerchantReturnUrl],
            'timezone' => ['nullable', 'string', 'max:64'],
            'default_currency' => ['nullable', 'string', 'size:3'],
            'platform_fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'gateway_fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'use_provider_gateway_fee' => ['nullable', 'boolean'],
            'commission_notes' => ['nullable', 'string', 'max:1000'],

            'kyc' => [Rule::requiredIf($requiresKyc), 'array'],
            'kyc.business_type' => [Rule::requiredIf($requiresKyc), 'string', Rule::in([
                'individual',
                'proprietorship',
                'partnership',
                'private_limited',
                'public_limited',
                'ngo',
                'other',
            ])],
            'kyc.business_category' => [Rule::requiredIf($requiresKyc), 'string', 'max:120'],
            'kyc.trade_license_number' => [Rule::requiredIf($requiresKyc), 'string', 'max:120'],
            'kyc.tin_number' => [Rule::requiredIf($requiresKyc), 'string', 'max:120'],
            'kyc.national_id_number' => [Rule::requiredIf($requiresKyc), 'string', 'max:120'],
            'kyc.authorized_signatory_name' => [Rule::requiredIf($requiresKyc), 'string', 'max:255'],
            'kyc.authorized_signatory_designation' => [Rule::requiredIf($requiresKyc), 'string', 'max:255'],
            'kyc.authorized_signatory_nid' => [Rule::requiredIf($requiresKyc), 'string', 'max:120'],
            'kyc.bank_account_name' => [Rule::requiredIf($requiresKyc), 'string', 'max:255'],
            'kyc.bank_account_number' => [Rule::requiredIf($requiresKyc), 'string', 'max:120'],
            'kyc.bank_name' => [Rule::requiredIf($requiresKyc), 'string', 'max:255'],
            'kyc.bank_branch' => [Rule::requiredIf($requiresKyc), 'string', 'max:255'],
            'kyc.settlement_mobile' => [Rule::requiredIf($requiresKyc), 'string', 'max:40'],
            'kyc.estimated_monthly_volume' => [Rule::requiredIf($requiresKyc), 'numeric', 'min:0'],
            'kyc.expected_avg_ticket_size' => [Rule::requiredIf($requiresKyc), 'numeric', 'min:0'],
            'kyc.website_or_social_url' => ['nullable', 'url', 'max:500'],
            'kyc.documents' => [Rule::requiredIf($requiresKyc), 'array'],
            'kyc.documents.trade_license_url' => [Rule::requiredIf($requiresKyc), 'url', 'max:1000'],
            'kyc.documents.tin_certificate_url' => ['nullable', 'url', 'max:1000'],
            'kyc.documents.signatory_nid_front_url' => [Rule::requiredIf($requiresKyc), 'url', 'max:1000'],
            'kyc.documents.signatory_nid_back_url' => [Rule::requiredIf($requiresKyc), 'url', 'max:1000'],
            'kyc.documents.bank_statement_url' => [Rule::requiredIf($requiresKyc), 'url', 'max:1000'],
        ];
    }
}
