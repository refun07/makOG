<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Services\Audit\AuditLogService;
use Illuminate\Console\Command;

class ReconcilePendingTransactionsCommand extends Command
{
    protected $signature = 'billing:reconcile-pending-transactions';

    protected $description = 'Reconcile stale pending transactions';

    public function __construct(private readonly AuditLogService $auditLogService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = 0;

        Transaction::query()
            ->where('status', 'pending')
            ->where('created_at', '<', now()->subHours(2))
            ->whereNull('finalized_at')
            ->chunkById(200, function ($transactions) use (&$count): void {
                foreach ($transactions as $transaction) {
                    $transaction->update([
                        'status' => 'failed',
                        'failed_at' => now(),
                        'finalized_at' => now(),
                    ]);

                    $this->auditLogService->log([
                        'organization_id' => $transaction->organization_id,
                        'actor_type' => 'system',
                        'action' => 'transaction.reconciled',
                        'resource_type' => 'transaction',
                        'resource_id' => (string) $transaction->id,
                        'context' => ['reason' => 'stale_pending_timeout'],
                    ]);

                    $count++;
                }
            });

        $this->info("Reconciled {$count} pending transactions.");

        return self::SUCCESS;
    }
}
