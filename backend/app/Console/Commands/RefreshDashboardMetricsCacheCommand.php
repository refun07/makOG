<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class RefreshDashboardMetricsCacheCommand extends Command
{
    protected $signature = 'billing:refresh-dashboard-metrics';

    protected $description = 'Refresh dashboard analytics cache';

    public function __construct(private readonly AnalyticsService $analyticsService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        Organization::query()->chunkById(100, function ($organizations): void {
            foreach ($organizations as $organization) {
                Cache::put(
                    key: "dashboard:overview:{$organization->id}",
                    value: $this->analyticsService->overview($organization->id),
                    ttl: now()->addMinutes(15),
                );
            }
        });

        $this->info('Dashboard metrics cache refreshed.');

        return self::SUCCESS;
    }
}
