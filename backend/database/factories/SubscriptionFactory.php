<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Subscription> */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'customer_id' => Customer::factory(),
            'plan_id' => Plan::factory(),
            'plan_price_id' => PlanPrice::factory(),
            'external_id' => 'sub_'.$this->faker->unique()->numerify('#####'),
            'status' => 'active',
            'billing_mode' => 'invoice_based',
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
            'grace_period_ends_at' => now()->addDays(3),
        ];
    }
}
