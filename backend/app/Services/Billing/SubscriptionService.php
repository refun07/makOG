<?php

namespace App\Services\Billing;

use App\Models\Customer;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\SubscriptionItem;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function create(
        int $organizationId,
        Customer $customer,
        Plan $plan,
        PlanPrice $price,
        ?string $externalId = null,
        string $billingMode = 'invoice_based'
    ): Subscription {
        return DB::transaction(function () use ($organizationId, $customer, $plan, $price, $externalId, $billingMode): Subscription {
            $trialEndsAt = $plan->trial_days > 0 ? now()->addDays($plan->trial_days) : null;
            $status = $trialEndsAt ? 'trialing' : 'active';

            $subscription = Subscription::query()->create([
                'organization_id' => $organizationId,
                'customer_id' => $customer->id,
                'plan_id' => $plan->id,
                'plan_price_id' => $price->id,
                'external_id' => $externalId,
                'status' => $status,
                'billing_mode' => $billingMode,
                'trial_ends_at' => $trialEndsAt,
                'current_period_start' => now(),
                'current_period_end' => now()->addMonth(),
                'grace_period_ends_at' => now()->addDays($plan->grace_period_days),
            ]);

            SubscriptionItem::query()->create([
                'subscription_id' => $subscription->id,
                'plan_price_id' => $price->id,
                'quantity' => 1,
                'unit_amount' => $price->amount,
                'subtotal' => $price->amount,
            ]);

            return $subscription->refresh();
        });
    }

    public function handleSuccessfulPayment(Subscription $subscription): Subscription
    {
        $subscription->update([
            'status' => 'active',
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
            'grace_period_ends_at' => now()->addDays($subscription->plan->grace_period_days),
        ]);

        return $subscription->refresh();
    }

    public function handleFailedPayment(Subscription $subscription): Subscription
    {
        $subscription->update([
            'status' => 'past_due',
            'grace_period_ends_at' => now()->addDays($subscription->plan->grace_period_days),
        ]);

        return $subscription->refresh();
    }
}
