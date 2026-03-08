<?php

namespace App\Http\Requests\Subscription;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'plan_price_id' => ['nullable', 'integer', 'exists:plan_prices,id'],
            'external_id' => ['nullable', 'string', 'max:255'],
            'billing_mode' => ['nullable', 'in:invoice_based,automatic'],
            'create_invoice_now' => ['nullable', 'boolean'],
            'due_in_days' => ['nullable', 'integer', 'min:0', 'max:60'],
        ];
    }
}
