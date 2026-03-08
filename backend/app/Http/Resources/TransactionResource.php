<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $feeRates = $this->meta['fee_rates'] ?? null;

        return [
            'id' => $this->id,
            'transaction_reference' => $this->transaction_reference,
            'gateway_reference' => $this->gateway_reference,
            'status' => $this->status,
            'gateway_name' => $this->gateway_name,
            'idempotency_key' => $this->idempotency_key,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'platform_fee' => $this->platform_fee,
            'gateway_fee' => $this->gateway_fee,
            'net_amount' => $this->net_amount,
            'invoice_id' => $this->invoice_id,
            'subscription_id' => $this->subscription_id,
            'payment_link_id' => $this->payment_link_id,
            'checkout_session_id' => $this->checkout_session_id,
            'paid_at' => $this->paid_at,
            'failed_at' => $this->failed_at,
            'finalized_at' => $this->finalized_at,
            'fee_rates' => [
                'platform_fee_percent' => $feeRates['platform_fee_percent'] ?? null,
                'gateway_fee_percent' => $feeRates['gateway_fee_percent'] ?? null,
                'gateway_fee_source' => $feeRates['gateway_fee_source'] ?? null,
                'provider_gateway_fee_percent' => $feeRates['provider_gateway_fee_percent'] ?? null,
                'merchant_gateway_fee_percent' => $feeRates['merchant_gateway_fee_percent'] ?? null,
                'settlement_delay_days' => $feeRates['settlement_delay_days'] ?? null,
            ],
            'organization' => $this->whenLoaded('organization', fn () => [
                'id' => $this->organization?->id,
                'name' => $this->organization?->name,
                'slug' => $this->organization?->slug,
                'platform_fee_percent' => $this->organization?->platform_fee_percent,
                'gateway_fee_percent' => $this->organization?->gateway_fee_percent,
            ]),
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer?->id,
                'name' => $this->customer?->name,
                'email' => $this->customer?->email,
                'phone' => $this->customer?->phone,
            ]),
            'invoice' => $this->whenLoaded('invoice', fn () => [
                'id' => $this->invoice?->id,
                'invoice_number' => $this->invoice?->invoice_number,
                'status' => $this->invoice?->status,
                'due_at' => $this->invoice?->due_at,
            ]),
            'subscription' => $this->whenLoaded('subscription', fn () => [
                'id' => $this->subscription?->id,
                'status' => $this->subscription?->status,
                'current_period_end' => $this->subscription?->current_period_end,
            ]),
            'payment_link' => $this->whenLoaded('paymentLink', fn () => [
                'id' => $this->paymentLink?->id,
                'token' => $this->paymentLink?->token,
                'type' => $this->paymentLink?->type,
                'status' => $this->paymentLink?->status,
            ]),
            'checkout_session' => $this->whenLoaded('checkoutSession', fn () => [
                'id' => $this->checkoutSession?->id,
                'status' => $this->checkoutSession?->status,
                'gateway_session_id' => $this->checkoutSession?->gateway_session_id,
            ]),
            'ledger_entry' => $this->whenLoaded('ledgerEntry', fn () => [
                'id' => $this->ledgerEntry?->id,
                'settlement_status' => $this->ledgerEntry?->settlement_status,
                'available_on' => $this->ledgerEntry?->available_on,
                'settled_at' => $this->ledgerEntry?->settled_at,
            ]),
            'callbacks_count' => $this->whenCounted('callbacks'),
            'ipn_count' => $this->whenCounted('ipnLogs'),
            'latest_callback' => $this->whenLoaded('latestCallback', fn () => [
                'id' => $this->latestCallback?->id,
                'callback_type' => $this->latestCallback?->callback_type,
                'external_event_id' => $this->latestCallback?->external_event_id,
                'is_verified' => $this->latestCallback?->is_verified,
                'processing_status' => $this->latestCallback?->processing_status,
                'error_message' => $this->latestCallback?->error_message,
                'processed_at' => $this->latestCallback?->processed_at,
                'created_at' => $this->latestCallback?->created_at,
            ]),
            'latest_ipn_log' => $this->whenLoaded('latestIpnLog', fn () => [
                'id' => $this->latestIpnLog?->id,
                'verification_status' => $this->latestIpnLog?->verification_status,
                'received_at' => $this->latestIpnLog?->received_at,
                'processed_at' => $this->latestIpnLog?->processed_at,
                'created_at' => $this->latestIpnLog?->created_at,
            ]),
            'meta' => $this->meta,
            'created_at' => $this->created_at,
        ];
    }
}
