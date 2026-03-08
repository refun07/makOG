<?php

namespace App\Http\Requests\Admin;

use App\Rules\ValidMerchantReturnUrl;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMerchantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', 'in:active,inactive,suspended'],
            'business_name' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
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
            'onboarding_status' => ['nullable', 'string', 'in:pending,kyc_pending,completed,rejected'],
            'kyc_verification_status' => ['nullable', 'string', 'in:pending,approved,rejected'],
            'kyc_rejection_reason' => ['nullable', 'string', 'max:2000'],
            'commission_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
