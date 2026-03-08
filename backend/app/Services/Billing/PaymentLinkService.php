<?php

namespace App\Services\Billing;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PaymentLink;
use Illuminate\Support\Str;

class PaymentLinkService
{
    public function createForInvoice(Invoice $invoice, ?string $returnUrl = null): PaymentLink
    {
        return PaymentLink::query()->create([
            'organization_id' => $invoice->organization_id,
            'customer_id' => $invoice->customer_id,
            'invoice_id' => $invoice->id,
            'type' => 'renewal',
            'token' => Str::lower(Str::random(40)),
            'title' => 'Invoice '.$invoice->invoice_number,
            'description' => 'Renewal invoice payment',
            'amount' => $invoice->amount_due,
            'currency' => $invoice->currency,
            'status' => 'active',
            'merchant_return_url' => $returnUrl,
            'expires_at' => now()->addDays(7),
        ]);
    }

    public function createOneTime(
        int $organizationId,
        ?Customer $customer,
        string $title,
        float $amount,
        string $currency = 'BDT',
        ?string $returnUrl = null,
    ): PaymentLink {
        return PaymentLink::query()->create([
            'organization_id' => $organizationId,
            'customer_id' => $customer?->id,
            'type' => 'one_time',
            'token' => Str::lower(Str::random(40)),
            'title' => $title,
            'amount' => $amount,
            'currency' => $currency,
            'status' => 'active',
            'merchant_return_url' => $returnUrl,
            'expires_at' => now()->addDays(7),
        ]);
    }
}
