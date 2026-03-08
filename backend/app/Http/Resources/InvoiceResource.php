<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'status' => $this->status,
            'currency' => $this->currency,
            'total' => $this->total,
            'amount_paid' => $this->amount_paid,
            'amount_due' => $this->amount_due,
            'due_at' => $this->due_at,
            'paid_at' => $this->paid_at,
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer?->id,
                'name' => $this->customer?->name,
            ]),
            'subscription_id' => $this->subscription_id,
            'line_items' => $this->whenLoaded('lineItems', fn () => $this->lineItems->map(fn ($lineItem) => [
                'id' => $lineItem->id,
                'description' => $lineItem->description,
                'quantity' => $lineItem->quantity,
                'unit_amount' => $lineItem->unit_amount,
                'amount' => $lineItem->amount,
            ])),
        ];
    }
}
