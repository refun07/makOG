<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Transaction extends Model
{
    use BelongsToOrganization;
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'customer_id',
        'invoice_id',
        'subscription_id',
        'payment_link_id',
        'checkout_session_id',
        'transaction_reference',
        'gateway_name',
        'gateway_reference',
        'status',
        'currency',
        'amount',
        'platform_fee',
        'gateway_fee',
        'net_amount',
        'idempotency_key',
        'paid_at',
        'failed_at',
        'finalized_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'platform_fee' => 'decimal:2',
            'gateway_fee' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'failed_at' => 'datetime',
            'finalized_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function paymentLink(): BelongsTo
    {
        return $this->belongsTo(PaymentLink::class);
    }

    public function checkoutSession(): BelongsTo
    {
        return $this->belongsTo(CheckoutSession::class);
    }

    public function callbacks(): HasMany
    {
        return $this->hasMany(GatewayCallback::class);
    }

    public function latestCallback(): HasOne
    {
        return $this->hasOne(GatewayCallback::class)->latestOfMany();
    }

    public function ipnLogs(): HasMany
    {
        return $this->hasMany(GatewayIpnLog::class);
    }

    public function latestIpnLog(): HasOne
    {
        return $this->hasOne(GatewayIpnLog::class)->latestOfMany();
    }

    public function ledgerEntry(): HasOne
    {
        return $this->hasOne(MerchantLedger::class);
    }
}
