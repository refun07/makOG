<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WebhookEndpointResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'status' => $this->status,
            'events' => $this->events,
            'signing_secret' => $this->when($request->boolean('include_secret'), $this->signing_secret),
            'created_at' => $this->created_at,
            'deliveries' => $this->whenLoaded('deliveries', fn () => $this->deliveries->take(20)->map(fn ($delivery) => [
                'id' => $delivery->id,
                'event_name' => $delivery->event_name,
                'status' => $delivery->status,
                'attempt' => $delivery->attempt,
                'response_status' => $delivery->response_status,
                'next_retry_at' => $delivery->next_retry_at,
                'delivered_at' => $delivery->delivered_at,
                'created_at' => $delivery->created_at,
            ])),
        ];
    }
}
