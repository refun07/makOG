<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Webhook\StoreWebhookEndpointRequest;
use App\Http\Resources\WebhookEndpointResource;
use App\Models\MerchantWebhookEndpoint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookEndpointController extends Controller
{
    public function index(Request $request)
    {
        $endpoints = MerchantWebhookEndpoint::query()
            ->forOrganization($this->organizationId($request))
            ->with(['deliveries' => fn ($q) => $q->latest()->limit(20)])
            ->latest()
            ->paginate(20);

        return WebhookEndpointResource::collection($endpoints);
    }

    public function store(StoreWebhookEndpointRequest $request): JsonResponse
    {
        $endpoint = MerchantWebhookEndpoint::query()->create([
            'organization_id' => $this->organizationId($request),
            'created_by' => $request->user()?->id,
            ...$request->validated(),
        ]);

        return (new WebhookEndpointResource($endpoint))->response()->setStatusCode(201);
    }

    public function show(Request $request, MerchantWebhookEndpoint $webhook)
    {
        $this->authorize('view', $webhook);

        return new WebhookEndpointResource($webhook->load('deliveries'));
    }
}
