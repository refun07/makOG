<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MerchantWebhookEndpoint extends Model
{
    use BelongsToOrganization;
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'created_by',
        'url',
        'status',
        'signing_secret',
        'events',
    ];

    protected function casts(): array
    {
        return [
            'events' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $endpoint): void {
            $endpoint->signing_secret ??= 'whsec_'.Str::random(40);
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(MerchantWebhookDelivery::class);
    }
}
