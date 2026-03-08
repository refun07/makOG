<?php

return [
    'platform_fee_percent' => env('BILLING_PLATFORM_FEE_PERCENT', 2.0),
    'gateway_fee_percent' => env('BILLING_GATEWAY_FEE_PERCENT', 1.5),
    'settlement_delay_days' => env('BILLING_SETTLEMENT_DELAY_DAYS', 2),
    'merchant_api_rate_limit_per_minute' => env('BILLING_MERCHANT_API_RATE_LIMIT', 120),
    'webhook_max_attempts' => env('BILLING_WEBHOOK_MAX_ATTEMPTS', 5),
    'webhook_queue' => env('BILLING_WEBHOOK_QUEUE', 'webhooks'),
    'webhook_sync_fallback' => env('BILLING_WEBHOOK_SYNC_FALLBACK', true),
    'webhook_dispatch_retry_delay_seconds' => env('BILLING_WEBHOOK_DISPATCH_RETRY_DELAY_SECONDS', 60),
    'blocked_return_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('BILLING_BLOCKED_RETURN_HOSTS', 'merchant.example,example.com,www.example.com'))))),
    'blocked_return_host_suffixes' => array_values(array_filter(array_map('trim', explode(',', (string) env('BILLING_BLOCKED_RETURN_HOST_SUFFIXES', 'example,invalid,test'))))),
    'default_timezone' => env('BILLING_DEFAULT_TIMEZONE', 'Asia/Dhaka'),
];
