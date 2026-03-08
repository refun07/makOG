<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Plan> */
class PlanFactory extends Factory
{
    protected $model = Plan::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => $this->faker->words(2, true),
            'code' => strtoupper($this->faker->unique()->bothify('PLAN###')),
            'description' => $this->faker->sentence(),
            'trial_days' => $this->faker->numberBetween(0, 14),
            'grace_period_days' => $this->faker->numberBetween(3, 7),
            'is_active' => true,
        ];
    }
}
