<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Invoice> */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'customer_id' => Customer::factory(),
            'subscription_id' => null,
            'invoice_number' => 'INV-1-'.now()->format('Ym').'-'.$this->faker->unique()->numerify('####'),
            'status' => 'open',
            'currency' => 'BDT',
            'subtotal' => 999,
            'tax_amount' => 0,
            'total' => 999,
            'amount_paid' => 0,
            'amount_due' => 999,
            'issued_at' => now(),
            'due_at' => now()->addDays(2),
            'snapshot' => [],
        ];
    }
}
