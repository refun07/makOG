<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use App\Models\PlanPrice;
use App\Models\Subscription;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function createForSubscription(Subscription $subscription, CarbonInterface $dueAt): Invoice
    {
        $price = $subscription->planPrice()->firstOrFail();

        return DB::transaction(function () use ($subscription, $price, $dueAt): Invoice {
            $invoice = Invoice::query()->create([
                'organization_id' => $subscription->organization_id,
                'customer_id' => $subscription->customer_id,
                'subscription_id' => $subscription->id,
                'invoice_number' => $this->nextInvoiceNumber($subscription->organization_id),
                'status' => 'open',
                'currency' => $price->currency,
                'subtotal' => $price->amount,
                'tax_amount' => 0,
                'total' => $price->amount,
                'amount_paid' => 0,
                'amount_due' => $price->amount,
                'issued_at' => now(),
                'due_at' => $dueAt,
                'snapshot' => $this->buildSnapshot($subscription, $price),
            ]);

            $invoice->lineItems()->create([
                'plan_id' => $subscription->plan_id,
                'description' => sprintf('Monthly subscription for %s', $subscription->plan->name),
                'quantity' => 1,
                'unit_amount' => $price->amount,
                'amount' => $price->amount,
            ]);

            return $invoice->refresh();
        });
    }

    public function markPaid(Invoice $invoice): Invoice
    {
        $invoice->update([
            'status' => 'paid',
            'amount_paid' => $invoice->total,
            'amount_due' => 0,
            'paid_at' => now(),
        ]);

        return $invoice->refresh();
    }

    public function markPaymentFailed(Invoice $invoice): Invoice
    {
        $invoice->update([
            'status' => 'past_due',
        ]);

        return $invoice->refresh();
    }

    private function buildSnapshot(Subscription $subscription, PlanPrice $price): array
    {
        return [
            'subscription' => [
                'id' => $subscription->id,
                'status' => $subscription->status,
                'billing_mode' => $subscription->billing_mode,
            ],
            'plan' => [
                'id' => $subscription->plan->id,
                'name' => $subscription->plan->name,
                'code' => $subscription->plan->code,
                'trial_days' => $subscription->plan->trial_days,
                'grace_period_days' => $subscription->plan->grace_period_days,
            ],
            'price' => [
                'id' => $price->id,
                'amount' => $price->amount,
                'currency' => $price->currency,
                'interval_unit' => $price->interval_unit,
                'interval_count' => $price->interval_count,
            ],
        ];
    }

    private function nextInvoiceNumber(int $organizationId): string
    {
        $prefix = now()->format('Ym');

        $latest = Invoice::query()
            ->where('organization_id', $organizationId)
            ->where('invoice_number', 'like', "INV-{$organizationId}-{$prefix}-%")
            ->latest('id')
            ->first();

        $next = 1;

        if ($latest) {
            $parts = explode('-', $latest->invoice_number);
            $next = ((int) end($parts)) + 1;
        }

        return sprintf('INV-%d-%s-%04d', $organizationId, $prefix, $next);
    }
}
