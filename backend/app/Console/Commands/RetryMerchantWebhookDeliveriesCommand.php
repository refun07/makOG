<?php

namespace App\Console\Commands;

use App\Models\MerchantWebhookDelivery;
use App\Services\Webhooks\MerchantWebhookService;
use Illuminate\Console\Command;

class RetryMerchantWebhookDeliveriesCommand extends Command
{
    protected $signature = 'billing:retry-merchant-webhooks';

    protected $description = 'Retry pending merchant webhook deliveries';

    public function __construct(private readonly MerchantWebhookService $merchantWebhookService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = 0;

        MerchantWebhookDelivery::query()
            ->where('status', 'pending')
            ->whereNotNull('next_retry_at')
            ->where('next_retry_at', '<=', now())
            ->chunkById(200, function ($deliveries) use (&$count): void {
                foreach ($deliveries as $delivery) {
                    $this->merchantWebhookService->dispatchDelivery($delivery->id);
                    $count++;
                }
            });

        $this->info("Queued {$count} webhook retries.");

        return self::SUCCESS;
    }
}
