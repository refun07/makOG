<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentLinkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'token' => $this->token,
            'type' => $this->type,
            'title' => $this->title,
            'description' => $this->description,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'invoice_id' => $this->invoice_id,
            'customer_id' => $this->customer_id,
            'checkout_url' => route('checkout.show', ['token' => $this->token]),
            'merchant_return_url' => $this->merchant_return_url,
            'expires_at' => $this->expires_at,
            'created_at' => $this->created_at,
        ];
    }
}
