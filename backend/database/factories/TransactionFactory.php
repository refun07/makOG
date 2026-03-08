<?php

namespace Database\Factories;

use App\Models\PaymentLink;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Transaction> */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'organization_id' => \App\Models\Organization::factory(),
            'customer_id' => \App\Models\Customer::factory(),
            'invoice_id' => \App\Models\Invoice::factory(),
            'subscription_id' => null,
            'payment_link_id' => PaymentLink::factory(),
            'transaction_reference' => 'TXN-'.strtoupper($this->faker->unique()->bothify('##############')),
            'gateway_name' => 'sslcommerz',
            'status' => 'pending',
            'currency' => 'BDT',
            'amount' => 999,
        ];
    }
}
