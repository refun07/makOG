<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MerchantLedger extends Model
{
    use BelongsToOrganization;
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'transaction_id',
        'entry_type',
        'reference',
        'currency',
        'amount_gross',
        'amount_platform_fee',
        'amount_gateway_fee',
        'amount_net',
        'settlement_status',
        'available_on',
        'settled_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'amount_gross' => 'decimal:2',
            'amount_platform_fee' => 'decimal:2',
            'amount_gateway_fee' => 'decimal:2',
            'amount_net' => 'decimal:2',
            'available_on' => 'datetime',
            'settled_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
