<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateSettingsRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->organization($request),
        ]);
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $organization = $this->organization($request);

        if (! $organization) {
            return response()->json(['message' => 'Organization not resolved.'], 422);
        }

        $payload = $request->validated();

        if (! $request->user()?->is_platform_admin) {
            unset(
                $payload['platform_fee_percent'],
                $payload['gateway_fee_percent'],
                $payload['use_provider_gateway_fee'],
                $payload['commission_notes'],
            );
        }

        $organization->update($payload);

        return response()->json(['data' => $organization->refresh()]);
    }
}
