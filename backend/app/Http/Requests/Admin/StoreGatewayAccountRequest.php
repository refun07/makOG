<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreGatewayAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gateway_name' => ['required', 'string', 'max:60', 'regex:/^[a-zA-Z0-9_-]+$/', 'unique:gateway_accounts,gateway_name'],
            'account_label' => ['required', 'string', 'max:255'],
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

    protected function prepareForValidation(): void
    {
        $gatewayName = trim((string) $this->input('gateway_name', ''));
        $normalizedGatewayName = $this->normalizeGatewayName($gatewayName);
        $supportedMethods = $this->input('config.supported_methods');

        if (is_string($supportedMethods)) {
            $supportedMethods = collect(explode(',', $supportedMethods))
                ->map(fn ($method) => Str::upper(trim((string) $method)))
                ->filter(fn ($method) => $method !== '')
                ->values()
                ->all();
        } elseif (is_array($supportedMethods)) {
            $supportedMethods = collect($supportedMethods)
                ->map(fn ($method) => Str::upper(trim((string) $method)))
                ->filter(fn ($method) => $method !== '')
                ->values()
                ->all();
        }

        $config = $this->input('config', []);
        if (is_array($config) && isset($supportedMethods)) {
            $config['supported_methods'] = $supportedMethods;
        }

        $this->merge([
            'gateway_name' => $normalizedGatewayName,
            'config' => $config,
            'mode' => Str::lower((string) $this->input('mode', 'sandbox')),
        ]);
    }

    private function normalizeGatewayName(string $gatewayName): string
    {
        $normalized = Str::lower($gatewayName);
        $normalized = preg_replace('/[^a-z0-9_-]+/', '_', $normalized) ?? '';
        $normalized = preg_replace('/_+/', '_', $normalized) ?? '';

        return trim($normalized, '_-');
    }
}
