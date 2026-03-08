<?php

namespace App\Services\Ledger;

use App\Models\MerchantLedger;
use App\Models\Transaction;

class LedgerService
{
    public function addTransactionEntry(Transaction $transaction): MerchantLedger
    {
        $settlementDelayDays = (int) ($transaction->meta['fee_rates']['settlement_delay_days'] ?? config('billing.settlement_delay_days', 2));

        return MerchantLedger::query()->firstOrCreate(
            [
                'organization_id' => $transaction->organization_id,
                'transaction_id' => $transaction->id,
                'entry_type' => 'collection',
            ],
            [
                'reference' => $transaction->transaction_reference,
                'currency' => $transaction->currency,
                'amount_gross' => $transaction->amount,
                'amount_platform_fee' => $transaction->platform_fee,
                'amount_gateway_fee' => $transaction->gateway_fee,
                'amount_net' => $transaction->net_amount,
                'settlement_status' => 'pending',
                'available_on' => now()->addDays(max(0, $settlementDelayDays)),
            ]
        );
    }
}
