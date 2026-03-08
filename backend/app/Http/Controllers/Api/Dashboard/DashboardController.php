<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly AnalyticsService $analyticsService)
    {
    }

    public function overview(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->analyticsService->overview($this->organizationId($request)),
        ]);
    }
}
