<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Organization extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'name',
        'business_name',
        'slug',
        'status',
        'default_currency',
        'timezone',
        'contact_name',
        'contact_email',
        'contact_phone',
        'website_url',
        'business_address',
        'success_return_url',
        'fail_return_url',
        'cancel_return_url',
        'webhook_secret',
        'platform_fee_percent',
        'gateway_fee_percent',
        'use_provider_gateway_fee',
        'onboarding_status',
        'onboarding_completed_at',
        'commission_notes',
    ];

    protected function casts(): array
    {
        return [
            'platform_fee_percent' => 'decimal:2',
            'gateway_fee_percent' => 'decimal:2',
            'use_provider_gateway_fee' => 'boolean',
            'onboarding_completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $organization): void {
            $organization->uuid ??= (string) Str::uuid();
            $organization->slug ??= Str::slug($organization->name.'-'.Str::random(6));
            $organization->webhook_secret ??= 'whsec_'.Str::random(36);
        });
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_members')
            ->using(OrganizationMember::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function paymentLinks(): HasMany
    {
        return $this->hasMany(PaymentLink::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function merchantLedgers(): HasMany
    {
        return $this->hasMany(MerchantLedger::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(Settlement::class);
    }

    public function merchantApiKeys(): HasMany
    {
        return $this->hasMany(MerchantApiKey::class);
    }

    public function webhookEndpoints(): HasMany
    {
        return $this->hasMany(MerchantWebhookEndpoint::class);
    }

    public function kycProfile(): HasOne
    {
        return $this->hasOne(MerchantKycProfile::class);
    }

    public function dunningRule()
    {
        return $this->hasOne(DunningRule::class);
    }
}
