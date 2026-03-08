<?php

namespace Tests\Feature\Billing;

use App\Models\Customer;
use App\Models\Organization;
use App\Models\Plan;
use App\Services\Billing\InvoiceService;
use App\Services\Billing\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_generates_invoice_with_snapshot_for_subscription(): void
    {
        $organization = Organization::factory()->create();
        $customer = Customer::factory()->create(['organization_id' => $organization->id]);
        $plan = Plan::factory()->create(['organization_id' => $organization->id, 'trial_days' => 0]);
        $price = $plan->prices()->create([
            'currency' => 'BDT',
            'amount' => 999,
            'interval_unit' => 'month',
            'interval_count' => 1,
            'is_default' => true,
        ]);

        $subscription = app(SubscriptionService::class)->create(
            organizationId: $organization->id,
            customer: $customer,
            plan: $plan,
            price: $price,
        );

        $invoice = app(InvoiceService::class)->createForSubscription($subscription, now()->addDays(2));

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'organization_id' => $organization->id,
            'status' => 'open',
            'currency' => 'BDT',
            'total' => 999,
        ]);

        $this->assertNotEmpty($invoice->snapshot['plan']['name'] ?? null);
        $this->assertCount(1, $invoice->lineItems);
    }
}
