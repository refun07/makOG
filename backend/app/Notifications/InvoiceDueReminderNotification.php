<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoiceDueReminderNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Invoice $invoice)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $latestLink = $this->invoice->paymentLinks()->latest()->first();
        $checkoutUrl = $latestLink ? route('checkout.show', ['token' => $latestLink->token]) : config('app.url');

        return (new MailMessage())
            ->subject('Invoice due reminder')
            ->line('Your invoice '.$this->invoice->invoice_number.' is due soon.')
            ->line('Amount due: '.$this->invoice->currency.' '.$this->invoice->amount_due)
            ->action('Pay now', $checkoutUrl)
            ->line('Thank you for using our billing platform.');
    }
}
