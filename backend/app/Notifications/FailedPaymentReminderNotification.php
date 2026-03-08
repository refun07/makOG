<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FailedPaymentReminderNotification extends Notification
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
            ->subject('Payment failed for invoice '.$this->invoice->invoice_number)
            ->line('We could not process your last payment attempt.')
            ->line('Amount due: '.$this->invoice->currency.' '.$this->invoice->amount_due)
            ->action('Retry payment', $checkoutUrl)
            ->line('Please complete payment before grace period ends.');
    }
}
