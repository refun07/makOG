<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGatewayAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_label' => ['nullable', 'string', 'max:255'],
            'mode' => ['nullable', 'in:sandbox,live'],
            'is_active' => ['nullable', 'boolean'],
            'config' => ['nullable', 'array'],
            'config.supported_methods' => ['nullable', 'array'],
            'config.supported_methods.*' => ['string', 'max:60'],
            'config.fees' => ['nullable', 'array'],
            'config.fees.gateway_fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'config.fees.settlement_delay_days' => ['nullable', 'integer', 'min:0', 'max:30'],
        ];
    }
}

