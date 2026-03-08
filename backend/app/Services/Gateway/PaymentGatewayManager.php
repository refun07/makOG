<?php

namespace App\Services\Gateway;

use InvalidArgumentException;

class PaymentGatewayManager
{
    public function __construct(private readonly SslCommerzGateway $sslCommerzGateway)
    {
    }

    public function gateway(string $name): PaymentGatewayInterface
    {
        return match ($name) {
            'sslcommerz' => $this->sslCommerzGateway,
            default => throw new InvalidArgumentException("Unsupported gateway [{$name}]."),
        };
    }
}
