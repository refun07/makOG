<?php

namespace Tests\Feature\Billing\Concerns;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\PaymentLink;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Transaction;

trait CreatesBillingFixtures
{
    protected function createBillingContext(): array
    {
        $organization = Organization::factory()->create();

        $customer = Customer::factory()->create([
            'organization_id' => $organization->id,
            'email' => 'customer@example.test',
        ]);

        $plan = Plan::factory()->create([
            'organization_id' => $organization->id,
            'trial_days' => 0,
            'grace_period_days' => 3,
        ]);

        $planPrice = $plan->prices()->create([
            'currency' => 'BDT',
            'amount' => 499,
            'interval_unit' => 'month',
            'interval_count' => 1,
            'is_default' => true,
        ]);

        $subscription = Subscription::query()->create([
            'organization_id' => $organization->id,
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'plan_price_id' => $planPrice->id,
            'status' => 'active',
            'billing_mode' => 'invoice_based',
            'current_period_start' => now()->subMonth(),
            'current_period_end' => now(),
            'grace_period_ends_at' => now()->addDays(3),
        ]);

        $invoice = Invoice::query()->create([
            'organization_id' => $organization->id,
            'customer_id' => $customer->id,
            'subscription_id' => $subscription->id,
            'invoice_number' => 'INV-'.$organization->id.'-'.now()->format('Ym').'-0001',
            'status' => 'open',
            'currency' => 'BDT',
            'subtotal' => 499,
            'tax_amount' => 0,
            'total' => 499,
            'amount_paid' => 0,
            'amount_due' => 499,
            'issued_at' => now(),
            'due_at' => now()->addDays(2),
            'snapshot' => [],
        ]);

        $paymentLink = PaymentLink::query()->create([
            'organization_id' => $organization->id,
            'customer_id' => $customer->id,
            'invoice_id' => $invoice->id,
            'type' => 'renewal',
            'token' => strtolower(str()->random(40)),
            'title' => 'Invoice '.$invoice->invoice_number,
            'amount' => 499,
            'currency' => 'BDT',
            'status' => 'active',
            'expires_at' => now()->addDays(7),
        ]);

        $transaction = Transaction::query()->create([
            'organization_id' => $organization->id,
            'customer_id' => $customer->id,
            'invoice_id' => $invoice->id,
            'subscription_id' => $subscription->id,
            'payment_link_id' => $paymentLink->id,
            'transaction_reference' => 'TXN-'.strtoupper(str()->random(14)),
            'gateway_name' => 'sslcommerz',
            'status' => 'pending',
            'currency' => 'BDT',
            'amount' => 499,
        ]);

        return compact('organization', 'customer', 'plan', 'planPrice', 'subscription', 'invoice', 'paymentLink', 'transaction');
    }
}
