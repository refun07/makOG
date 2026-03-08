<?php

namespace App\Events;

use App\Models\Transaction;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentStatusChanged
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Transaction $transaction,
        public readonly string $fromStatus,
        public readonly string $toStatus,
        public readonly string $callbackType,
        public readonly array $payload,
    ) {
    }
}
