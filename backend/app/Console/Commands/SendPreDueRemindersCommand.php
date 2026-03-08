<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\ReminderLog;
use App\Notifications\InvoiceDueReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendPreDueRemindersCommand extends Command
{
    protected $signature = 'billing:send-pre-due-reminders';

    protected $description = 'Send pre-due reminders for invoices';

    public function handle(): int
    {
        $sent = 0;

        Invoice::query()
            ->where('status', 'open')
            ->whereBetween('due_at', [now(), now()->addDay()])
            ->with('customer')
            ->chunkById(200, function ($invoices) use (&$sent): void {
                foreach ($invoices as $invoice) {
                    if (! $invoice->customer?->email) {
                        continue;
                    }

                    $alreadySent = ReminderLog::query()
                        ->where('invoice_id', $invoice->id)
                        ->where('type', 'pre_due')
                        ->where('created_at', '>=', now()->subDay())
                        ->exists();

                    if ($alreadySent) {
                        continue;
                    }

                    Notification::route('mail', $invoice->customer->email)
                        ->notify(new InvoiceDueReminderNotification($invoice));

                    ReminderLog::query()->create([
                        'organization_id' => $invoice->organization_id,
                        'customer_id' => $invoice->customer_id,
                        'subscription_id' => $invoice->subscription_id,
                        'invoice_id' => $invoice->id,
                        'type' => 'pre_due',
                        'channel' => 'email',
                        'sent_at' => now(),
                    ]);

                    $sent++;
                }
            });

        $this->info("Sent {$sent} pre-due reminders.");

        return self::SUCCESS;
    }
}
