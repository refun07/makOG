<?php

namespace App\Services\Billing;

use App\Models\GatewayAccount;
use App\Models\Organization;
use App\Models\Transaction;

class FeeResolverService
{
    public function resolve(Transaction $transaction): array
    {
        $organization = Organization::query()
            ->select(['id', 'platform_fee_percent', 'gateway_fee_percent', 'use_provider_gateway_fee'])
            ->find($transaction->organization_id);

        $gatewayAccount = GatewayAccount::query()
            ->where('gateway_name', $transaction->gateway_name)
            ->where('is_active', true)
            ->first();

        $providerGatewayFeePercent = $this->toFloat(data_get($gatewayAccount?->config, 'fees.gateway_fee_percent'))
            ?? (float) config('billing.gateway_fee_percent', 1.5);
        $providerSettlementDelayDays = (int) (data_get($gatewayAccount?->config, 'fees.settlement_delay_days') ?? config('billing.settlement_delay_days', 2));

        $platformFeePercent = $this->toFloat($organization?->platform_fee_percent)
            ?? (float) config('billing.platform_fee_percent', 2.0);

        $useProviderGatewayFee = (bool) ($organization?->use_provider_gateway_fee ?? true);
        $organizationGatewayFeePercent = $this->toFloat($organization?->gateway_fee_percent)
            ?? (float) config('billing.gateway_fee_percent', 1.5);
        $gatewayFeePercent = $useProviderGatewayFee
            ? $providerGatewayFeePercent
            : $organizationGatewayFeePercent;

        return [
            'platform_fee_percent' => $platformFeePercent,
            'gateway_fee_percent' => $gatewayFeePercent,
            'gateway_fee_source' => $useProviderGatewayFee ? 'provider' : 'merchant_override',
            'provider_gateway_fee_percent' => $providerGatewayFeePercent,
            'merchant_gateway_fee_percent' => $organizationGatewayFeePercent,
            'settlement_delay_days' => max(0, $providerSettlementDelayDays),
        ];
    }

    private function toFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }
}

