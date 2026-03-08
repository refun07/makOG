<?php

namespace Tests\Feature\Billing;

use App\Models\Invoice;
use App\Models\PaymentLink;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Billing\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class RenewalFlowTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    public function test_renewal_commands_generate_invoice_and_payment_link(): void
    {
        $context = $this->createBillingContext();

        Invoice::query()->where('id', $context['invoice']->id)->delete();

        Subscription::query()->where('id', $context['subscription']->id)->update([
            'status' => 'active',
            'current_period_end' => now()->subMinute(),
        ]);

        $this->artisan('billing:generate-renewal-invoices')->assertExitCode(0);

        $invoice = Invoice::query()->where('subscription_id', $context['subscription']->id)->latest('id')->first();
        $this->assertNotNull($invoice);
        $this->assertSame('open', $invoice->status);

        PaymentLink::query()->where('invoice_id', $invoice->id)->delete();

        $this->artisan('billing:create-renewal-payment-links')->assertExitCode(0);

        $this->assertDatabaseHas('payment_links', [
            'invoice_id' => $invoice->id,
            'status' => 'active',
            'type' => 'renewal',
        ]);
    }
}
