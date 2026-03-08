<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\MerchantLedger;
use App\Models\Settlement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BalanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orgId = $this->organizationId($request);

        $gross = MerchantLedger::query()->where('organization_id', $orgId)->sum('amount_gross');
        $platformFees = MerchantLedger::query()->where('organization_id', $orgId)->sum('amount_platform_fee');
        $gatewayFees = MerchantLedger::query()->where('organization_id', $orgId)->sum('amount_gateway_fee');
        $net = MerchantLedger::query()->where('organization_id', $orgId)->sum('amount_net');

        $settlements = Settlement::query()->where('organization_id', $orgId)->latest()->limit(20)->get();

        return response()->json([
            'summary' => [
                'gross_collected' => (float) $gross,
                'platform_fee' => (float) $platformFees,
                'gateway_fee' => (float) $gatewayFees,
                'net_balance' => (float) $net,
            ],
            'settlements' => $settlements,
        ]);
    }
}
