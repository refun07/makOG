<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Services\Ledger\LedgerService;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;

class UpdateMerchantLedgerCommand extends Command
{
    protected $signature = 'billing:update-ledgers';

    protected $description = 'Update merchant ledger entries from finalized transactions';

    public function __construct(private readonly LedgerService $ledgerService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = 0;

        Transaction::query()
            ->where('status', 'succeeded')
            ->whereNotExists(function (Builder $query): void {
                $query->selectRaw('1')
                    ->from('merchant_ledgers')
                    ->whereColumn('merchant_ledgers.transaction_id', 'transactions.id');
            })
            ->chunkById(200, function ($transactions) use (&$count): void {
                foreach ($transactions as $transaction) {
                    $this->ledgerService->addTransactionEntry($transaction);
                    $count++;
                }
            });

        $this->info("Inserted {$count} ledger entries.");

        return self::SUCCESS;
    }
}
