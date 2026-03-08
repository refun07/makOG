<?php

namespace App\Services\Gateway;

use App\Models\Transaction;

interface PaymentGatewayInterface
{
    public function createCheckoutSession(Transaction $transaction, array $context = []): array;

    public function createPaymentLink(array $payload): array;

    public function verifyPayment(array $payload): array;

    public function handleSuccessCallback(array $payload): array;

    public function handleFailCallback(array $payload): array;

    public function handleCancelCallback(array $payload): array;

    public function handleIpn(array $payload): array;

    public function refundPayment(Transaction $transaction, array $payload = []): array;

    public function getSupportedMethods(): array;
}
