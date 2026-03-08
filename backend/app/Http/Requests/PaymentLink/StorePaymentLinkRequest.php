<?php

namespace App\Http\Requests\PaymentLink;

use App\Rules\ValidMerchantReturnUrl;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'invoice_id' => ['nullable', 'integer', 'exists:invoices,id'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'title' => ['required_without:invoice_id', 'string', 'max:255'],
            'amount' => ['required_without:invoice_id', 'numeric', 'min:1'],
            'currency' => ['nullable', 'string', 'size:3'],
            'merchant_return_url' => ['nullable', 'url', 'max:500', new ValidMerchantReturnUrl],
            'expires_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
        ];
    }
}
