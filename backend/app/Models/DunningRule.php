<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DunningRule extends Model
{
    use BelongsToOrganization;
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'pre_due_days',
        'failed_retry_intervals',
        'max_retry_attempts',
        'grace_period_days',
        'cancel_after_grace',
    ];

    protected function casts(): array
    {
        return [
            'pre_due_days' => 'array',
            'failed_retry_intervals' => 'array',
            'cancel_after_grace' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
