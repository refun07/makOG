<?php

namespace App\Providers;

use App\Events\PaymentStatusChanged;
use App\Listeners\DispatchMerchantPaymentWebhooks;
use App\Listeners\RecordLedgerEntry;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        PaymentStatusChanged::class => [
            RecordLedgerEntry::class,
            DispatchMerchantPaymentWebhooks::class,
        ],
    ];

    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
