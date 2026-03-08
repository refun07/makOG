<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Transaction;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function __construct(private readonly AnalyticsService $analyticsService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $orgId = $this->organizationId($request);

        $dailyRevenue = Transaction::query()
            ->where('organization_id', $orgId)
            ->where('status', 'succeeded')
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('DATE(created_at) as day, SUM(amount) as revenue')
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $invoiceBreakdown = Invoice::query()
            ->where('organization_id', $orgId)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->get();

        return response()->json([
            'overview' => $this->analyticsService->overview($orgId),
            'daily_revenue' => $dailyRevenue,
            'invoice_breakdown' => $invoiceBreakdown,
        ]);
    }
}
