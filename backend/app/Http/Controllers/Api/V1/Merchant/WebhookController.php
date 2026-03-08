<?php

namespace App\Http\Controllers\Api\V1\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Webhook\StoreWebhookEndpointRequest;
use App\Http\Resources\WebhookEndpointResource;
use App\Models\MerchantWebhookEndpoint;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function index(Request $request)
    {
        $endpoints = MerchantWebhookEndpoint::query()
            ->forOrganization($this->organizationId($request))
            ->with(['deliveries' => fn ($q) => $q->latest()->limit(20)])
            ->get();

        return WebhookEndpointResource::collection($endpoints);
    }

    public function upsert(StoreWebhookEndpointRequest $request)
    {
        $endpoint = MerchantWebhookEndpoint::query()->updateOrCreate(
            [
                'organization_id' => $this->organizationId($request),
                'url' => $request->validated('url'),
            ],
            [
                'status' => $request->validated('status', 'active'),
                'events' => $request->validated('events', []),
            ]
        );

        return new WebhookEndpointResource($endpoint->load('deliveries'));
    }
}
