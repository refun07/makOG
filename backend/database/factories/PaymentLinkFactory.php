<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\PaymentLink;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<PaymentLink> */
class PaymentLinkFactory extends Factory
{
    protected $model = PaymentLink::class;

    public function definition(): array
    {
        return [
            'organization_id' => \App\Models\Organization::factory(),
            'customer_id' => \App\Models\Customer::factory(),
            'invoice_id' => Invoice::factory(),
            'type' => 'renewal',
            'token' => Str::lower(Str::random(40)),
            'title' => 'Invoice payment',
            'amount' => 999,
            'currency' => 'BDT',
            'status' => 'active',
            'expires_at' => now()->addDays(7),
        ];
    }
}
