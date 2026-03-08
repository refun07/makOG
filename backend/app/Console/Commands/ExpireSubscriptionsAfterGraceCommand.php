<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use Illuminate\Console\Command;

class ExpireSubscriptionsAfterGraceCommand extends Command
{
    protected $signature = 'billing:expire-subscriptions';

    protected $description = 'Expire or cancel subscriptions after grace period';

    public function handle(): int
    {
        $count = Subscription::query()
            ->whereIn('status', ['past_due', 'unpaid'])
            ->whereNotNull('grace_period_ends_at')
            ->where('grace_period_ends_at', '<', now())
            ->update([
                'status' => 'canceled',
                'canceled_at' => now(),
                'expires_at' => now(),
            ]);

        $this->info("Updated {$count} subscriptions to canceled.");

        return self::SUCCESS;
    }
}
