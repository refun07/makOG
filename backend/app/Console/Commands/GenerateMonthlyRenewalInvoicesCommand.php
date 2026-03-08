<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Services\Billing\InvoiceService;
use Illuminate\Console\Command;

class GenerateMonthlyRenewalInvoicesCommand extends Command
{
    protected $signature = 'billing:generate-renewal-invoices';

    protected $description = 'Generate monthly renewal invoices for active subscriptions';

    public function __construct(private readonly InvoiceService $invoiceService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = 0;

        Subscription::query()
            ->whereIn('status', ['active', 'trialing'])
            ->whereNotNull('current_period_end')
            ->where('current_period_end', '<=', now())
            ->with(['invoices', 'plan'])
            ->chunkById(100, function ($subscriptions) use (&$count): void {
                foreach ($subscriptions as $subscription) {
                    $hasOpenInvoice = $subscription->invoices()
                        ->whereIn('status', ['draft', 'open', 'past_due'])
                        ->exists();

                    if ($hasOpenInvoice) {
                        continue;
                    }

                    $this->invoiceService->createForSubscription($subscription, now()->addDays(2));
                    $count++;
                }
            });

        $this->info("Generated {$count} renewal invoices.");

        return self::SUCCESS;
    }
}
