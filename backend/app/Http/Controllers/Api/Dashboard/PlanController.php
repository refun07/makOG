<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plan\StorePlanRequest;
use App\Http\Resources\PlanResource;
use App\Models\Plan;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function index(Request $request)
    {
        $plans = Plan::query()->forOrganization($this->organizationId($request))
            ->with('prices')
            ->latest()
            ->paginate(20);

        return PlanResource::collection($plans);
    }

    public function store(StorePlanRequest $request)
    {
        $validated = $request->validated();

        $plan = Plan::query()->create([
            'organization_id' => $this->organizationId($request),
            'name' => $validated['name'],
            'code' => $validated['code'],
            'description' => $validated['description'] ?? null,
            'trial_days' => $validated['trial_days'] ?? 0,
            'grace_period_days' => $validated['grace_period_days'] ?? 3,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        $plan->prices()->create([
            'currency' => strtoupper($validated['currency'] ?? 'BDT'),
            'amount' => $validated['price'],
            'interval_unit' => 'month',
            'interval_count' => 1,
            'is_default' => true,
        ]);

        return (new PlanResource($plan->load('prices')))->response()->setStatusCode(201);
    }

    public function show(Request $request, Plan $plan)
    {
        $this->authorize('view', $plan);

        return new PlanResource($plan->load('prices'));
    }
}
