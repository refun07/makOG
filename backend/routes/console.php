<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('billing:generate-renewal-invoices')->dailyAt('01:00');
Schedule::command('billing:create-renewal-payment-links')->dailyAt('01:20');
Schedule::command('billing:send-pre-due-reminders')->hourly();
Schedule::command('billing:send-failed-payment-reminders')->hourly();
Schedule::command('billing:retry-merchant-webhooks')->everyFiveMinutes();
Schedule::command('billing:expire-subscriptions')->dailyAt('02:00');
Schedule::command('billing:reconcile-pending-transactions')->everyFifteenMinutes();
Schedule::command('billing:update-ledgers')->everyFifteenMinutes();
Schedule::command('billing:refresh-dashboard-metrics')->hourly();
