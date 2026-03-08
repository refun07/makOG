<?php

namespace App\Listeners;

use App\Events\PaymentStatusChanged;
use App\Services\Ledger\LedgerService;

class RecordLedgerEntry
{
    public function __construct(private readonly LedgerService $ledgerService)
    {
    }

    public function handle(PaymentStatusChanged $event): void
    {
        if ($event->toStatus !== 'succeeded') {
            return;
        }

        $this->ledgerService->addTransactionEntry($event->transaction);
    }
}
