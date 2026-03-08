<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\ReminderLog;
use App\Notifications\FailedPaymentReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendFailedPaymentRemindersCommand extends Command
{
    protected $signature = 'billing:send-failed-payment-reminders';

    protected $description = 'Send failed payment reminders for past due invoices';

    public function handle(): int
    {
        $sent = 0;

        Invoice::query()
            ->where('status', 'past_due')
            ->with('customer')
            ->chunkById(200, function ($invoices) use (&$sent): void {
                foreach ($invoices as $invoice) {
                    if (! $invoice->customer?->email) {
                        continue;
                    }

                    $alreadySent = ReminderLog::query()
                        ->where('invoice_id', $invoice->id)
                        ->where('type', 'failed_payment')
                        ->where('created_at', '>=', now()->subDay())
                        ->exists();

                    if ($alreadySent) {
                        continue;
                    }

                    Notification::route('mail', $invoice->customer->email)
                        ->notify(new FailedPaymentReminderNotification($invoice));

                    ReminderLog::query()->create([
                        'organization_id' => $invoice->organization_id,
                        'customer_id' => $invoice->customer_id,
                        'subscription_id' => $invoice->subscription_id,
                        'invoice_id' => $invoice->id,
                        'type' => 'failed_payment',
                        'channel' => 'email',
                        'sent_at' => now(),
                    ]);

                    $sent++;
                }
            });

        $this->info("Sent {$sent} failed payment reminders.");

        return self::SUCCESS;
    }
}
