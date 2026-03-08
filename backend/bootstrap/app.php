<?php

use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureMerchantPaymentsEnabled;
use App\Http\Middleware\LogMerchantApiRequest;
use App\Http\Middleware\MerchantApiKeyAuth;
use App\Http\Middleware\ResolveDashboardOrganization;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withCommands([
        __DIR__.'/../app/Console/Commands',
    ])
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'payments/sslcommerz/success',
            'payments/sslcommerz/fail',
            'payments/sslcommerz/cancel',
            'payments/sslcommerz/ipn',
        ]);

        $middleware->alias([
            'merchant.api' => MerchantApiKeyAuth::class,
            'merchant.api.log' => LogMerchantApiRequest::class,
            'merchant.payments.enabled' => EnsureMerchantPaymentsEnabled::class,
            'dashboard.organization' => ResolveDashboardOrganization::class,
            'platform.admin' => EnsurePlatformAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
    })->create();
