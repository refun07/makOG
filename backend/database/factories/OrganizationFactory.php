<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Organization> */
class OrganizationFactory extends Factory
{
    protected $model = Organization::class;

    public function definition(): array
    {
        $name = $this->faker->company();

        return [
            'uuid' => (string) Str::uuid(),
            'name' => $name,
            'business_name' => $name,
            'slug' => Str::slug($name.'-'.$this->faker->unique()->numerify('###')),
            'status' => 'active',
            'default_currency' => 'BDT',
            'timezone' => 'Asia/Dhaka',
            'platform_fee_percent' => 2.00,
            'gateway_fee_percent' => 1.50,
            'use_provider_gateway_fee' => true,
            'onboarding_status' => 'completed',
            'onboarding_completed_at' => now(),
            'webhook_secret' => 'whsec_'.Str::random(40),
        ];
    }
}
