<?php

namespace App\Http\Requests\Webhook;

use Illuminate\Foundation\Http\FormRequest;

class StoreWebhookEndpointRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'url' => ['required', 'url', 'max:500'],
            'status' => ['nullable', 'in:active,disabled'],
            'events' => ['nullable', 'array'],
            'events.*' => ['string', 'max:120'],
        ];
    }
}
