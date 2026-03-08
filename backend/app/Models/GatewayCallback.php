<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GatewayCallback extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'transaction_id',
        'gateway_name',
        'callback_type',
        'external_event_id',
        'is_verified',
        'processing_status',
        'error_message',
        'payload',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'payload' => 'array',
            'processed_at' => 'datetime',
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
