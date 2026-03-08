<?php

namespace App\Http\Controllers\Api\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGatewayAccountRequest;
use App\Http\Requests\Admin\UpdateGatewayAccountRequest;
use App\Models\GatewayAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GatewayAccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->ensureDefaultGateway();

        $accounts = GatewayAccount::query()
            ->orderByDesc('is_active')
            ->orderBy('gateway_name')
            ->get()
            ->map(fn (GatewayAccount $account): array => $this->serializeAccount($account))
            ->values();

        return response()->json([
            'data' => $accounts,
        ]);
    }

    public function store(StoreGatewayAccountRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $gatewayName = Str::lower(trim((string) $validated['gateway_name']));
        $supportedMethods = $validated['config']['supported_methods'] ?? [];
        $gatewayFeePercent = (float) ($validated['config']['fees']['gateway_fee_percent'] ?? config('billing.gateway_fee_percent', 1.5));
        $settlementDelayDays = (int) ($validated['config']['fees']['settlement_delay_days'] ?? config('billing.settlement_delay_days', 2));

        $account = GatewayAccount::query()->create([
            'gateway_name' => $gatewayName,
            'account_label' => $validated['account_label'],
            'mode' => $validated['mode'] ?? 'sandbox',
            'is_active' => $validated['is_active'] ?? true,
            'config' => [
                'supported_methods' => $supportedMethods,
                'fees' => [
                    'gateway_fee_percent' => $gatewayFeePercent,
                    'settlement_delay_days' => $settlementDelayDays,
                ],
            ],
        ]);

        return response()->json([
            'data' => $this->serializeAccount($account),
        ], 201);
    }

    public function update(UpdateGatewayAccountRequest $request, GatewayAccount $gatewayAccount): JsonResponse
    {
        $validated = $request->validated();
        $payload = [];

        foreach (['account_label', 'mode', 'is_active'] as $field) {
            if (array_key_exists($field, $validated)) {
                $payload[$field] = $validated[$field];
            }
        }

        if (array_key_exists('config', $validated)) {
            $existingConfig = is_array($gatewayAccount->config) ? $gatewayAccount->config : [];
            $payload['config'] = array_replace_recursive($existingConfig, $validated['config']);
        }

        if ($payload !== []) {
            $gatewayAccount->update($payload);
        }

        return response()->json([
            'data' => $this->serializeAccount($gatewayAccount->refresh()),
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

    private function serializeAccount(GatewayAccount $account): array
    {
        $providerGatewayFeePercent = (float) (data_get($account->config, 'fees.gateway_fee_percent') ?? config('billing.gateway_fee_percent', 1.5));
        $settlementDelayDays = (int) (data_get($account->config, 'fees.settlement_delay_days') ?? config('billing.settlement_delay_days', 2));

        return [
            'id' => $account->id,
            'gateway_name' => $account->gateway_name,
            'account_label' => $account->account_label,
            'mode' => $account->mode,
            'is_active' => $account->is_active,
            'config' => $account->config,
            'fees' => [
                'gateway_fee_percent' => $providerGatewayFeePercent,
                'settlement_delay_days' => $settlementDelayDays,
            ],
            'created_at' => $account->created_at,
            'updated_at' => $account->updated_at,
        ];
    }
}
