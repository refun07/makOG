<?php

namespace App\Services\Audit;

use App\Models\AuditLog;

class AuditLogService
{
    public function log(array $attributes): AuditLog
    {
        return AuditLog::query()->create([
            'organization_id' => $attributes['organization_id'] ?? null,
            'user_id' => $attributes['user_id'] ?? null,
            'actor_type' => $attributes['actor_type'] ?? 'system',
            'actor_id' => $attributes['actor_id'] ?? null,
            'action' => $attributes['action'],
            'resource_type' => $attributes['resource_type'] ?? null,
            'resource_id' => $attributes['resource_id'] ?? null,
            'request_id' => $attributes['request_id'] ?? null,
            'ip_address' => $attributes['ip_address'] ?? null,
            'context' => $attributes['context'] ?? null,
        ]);
    }
}
