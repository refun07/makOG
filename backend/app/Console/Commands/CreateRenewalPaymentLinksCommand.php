<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Services\Billing\PaymentLinkService;
use Illuminate\Console\Command;

class CreateRenewalPaymentLinksCommand extends Command
{
    protected $signature = 'billing:create-renewal-payment-links';

    protected $description = 'Create hosted payment links for unpaid renewal invoices';

    public function __construct(private readonly PaymentLinkService $paymentLinkService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = 0;

        Invoice::query()
            ->whereIn('status', ['open', 'past_due'])
            ->chunkById(200, function ($invoices) use (&$count): void {
                foreach ($invoices as $invoice) {
                    $hasActiveLink = $invoice->paymentLinks()
                        ->where('status', 'active')
                        ->where(function ($q): void {
                            $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                        })
                        ->exists();

                    if ($hasActiveLink) {
                        continue;
                    }

                    $this->paymentLinkService->createForInvoice($invoice);
                    $count++;
                }
            });

        $this->info("Created {$count} renewal payment links.");

        return self::SUCCESS;
    }
}
