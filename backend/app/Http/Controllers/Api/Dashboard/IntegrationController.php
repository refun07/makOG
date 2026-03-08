<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\GatewayAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IntegrationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->ensureDefaultGateway();

        $gateways = GatewayAccount::query()
            ->orderByDesc('is_active')
            ->orderBy('gateway_name')
            ->get()
            ->map(fn (GatewayAccount $gateway): array => $this->transformGateway($gateway))
            ->values();

        $primaryGateway = $gateways->first(fn (array $gateway): bool => (bool) $gateway['is_active']) ?? $gateways->first();

        $organization = $request->attributes->get('organization');
        $providerGatewayFeePercent = (float) ($primaryGateway['fees']['provider_gateway_fee_percent'] ?? config('billing.gateway_fee_percent', 1.5));
        $useProviderGatewayFee = (bool) ($organization?->use_provider_gateway_fee ?? true);
        $effectiveGatewayFeePercent = $useProviderGatewayFee
            ? $providerGatewayFeePercent
            : (float) ($organization?->gateway_fee_percent ?? config('billing.gateway_fee_percent', 1.5));

        return response()->json([
            'data' => [
                'gateway' => $primaryGateway,
                'gateways' => $gateways,
                'primary_gateway' => $primaryGateway,
                'model' => 'platform_owned_orchestration',
                'merchant_credentials_required' => false,
                'merchant_fee_profile' => [
                    'merchant_platform_fee_percent' => (float) ($organization?->platform_fee_percent ?? config('billing.platform_fee_percent', 2.0)),
                    'merchant_gateway_fee_percent' => (float) ($organization?->gateway_fee_percent ?? config('billing.gateway_fee_percent', 1.5)),
                    'use_provider_gateway_fee' => $useProviderGatewayFee,
                ],
                'fees' => [
                    'provider_gateway_fee_percent' => $providerGatewayFeePercent,
                    'merchant_platform_fee_percent' => (float) ($organization?->platform_fee_percent ?? config('billing.platform_fee_percent', 2.0)),
                    'merchant_gateway_fee_percent' => (float) ($organization?->gateway_fee_percent ?? config('billing.gateway_fee_percent', 1.5)),
                    'use_provider_gateway_fee' => $useProviderGatewayFee,
                    'effective_gateway_fee_percent' => $effectiveGatewayFeePercent,
                ],
            ],
        ]);
    }

    private function ensureDefaultGateway(): void
    {
        GatewayAccount::query()->firstOrCreate(
            ['gateway_name' => 'sslcommerz'],
            [
                'account_label' => 'Platform Master SSLCommerz',
                'mode' => config('services.sslcommerz.mode', 'sandbox'),
                'is_active' => true,
                'config' => [
                    'supported_methods' => ['BKASH', 'NAGAD', 'VISA', 'MASTERCARD'],
                    'fees' => [
                        'gateway_fee_percent' => (float) config('billing.gateway_fee_percent', 1.5),
                        'settlement_delay_days' => (int) config('billing.settlement_delay_days', 2),
                    ],
                ],
            ]
        );
    }

    private function transformGateway(GatewayAccount $gateway): array
    {
        return [
            'id' => $gateway->id,
            'gateway_name' => $gateway->gateway_name,
            'account_label' => $gateway->account_label,
            'mode' => $gateway->mode,
            'is_active' => $gateway->is_active,
            'config' => $gateway->config,
            'fees' => [
                'provider_gateway_fee_percent' => (float) (data_get($gateway->config, 'fees.gateway_fee_percent') ?? config('billing.gateway_fee_percent', 1.5)),
                'settlement_delay_days' => (int) (data_get($gateway->config, 'fees.settlement_delay_days') ?? config('billing.settlement_delay_days', 2)),
            ],
        ];
    }
}
