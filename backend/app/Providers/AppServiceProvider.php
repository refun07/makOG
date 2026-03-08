<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        RateLimiter::for('merchant-api', function (Request $request) {
            $key = $request->attributes->get('organization_id') ?: $request->ip();

            return Limit::perMinute((int) config('billing.merchant_api_rate_limit_per_minute', 120))
                ->by((string) $key);
        });
    }
}
