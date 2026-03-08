<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MerchantKycProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'business_type',
        'business_category',
        'trade_license_number',
        'tin_number',
        'national_id_number',
        'authorized_signatory_name',
        'authorized_signatory_designation',
        'authorized_signatory_nid',
        'bank_account_name',
        'bank_account_number',
        'bank_name',
        'bank_branch',
        'settlement_mobile',
        'estimated_monthly_volume',
        'expected_avg_ticket_size',
        'website_or_social_url',
        'documents',
        'verification_status',
        'submitted_at',
        'reviewed_at',
        'reviewed_by',
        'rejection_reason',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'documents' => 'array',
            'meta' => 'array',
            'estimated_monthly_volume' => 'decimal:2',
            'expected_avg_ticket_size' => 'decimal:2',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}

