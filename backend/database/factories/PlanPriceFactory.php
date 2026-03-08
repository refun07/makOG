<?php

namespace Database\Factories;

use App\Models\Plan;
use App\Models\PlanPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PlanPrice> */
class PlanPriceFactory extends Factory
{
    protected $model = PlanPrice::class;

    public function definition(): array
    {
        return [
            'plan_id' => Plan::factory(),
            'currency' => 'BDT',
            'amount' => $this->faker->randomElement([299, 499, 999, 1499]),
            'interval_unit' => 'month',
            'interval_count' => 1,
            'is_default' => true,
        ];
    }
}
