<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;

class LogMerchantApiRequest
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        AuditLog::query()->create([
            'organization_id' => $request->attributes->get('organization_id'),
            'actor_type' => 'merchant_api_key',
            'actor_id' => (string) $request->attributes->get('merchant_api_key_id'),
            'action' => 'merchant_api.request',
            'resource_type' => 'http_request',
            'resource_id' => $request->path(),
            'request_id' => (string) $request->headers->get('X-Request-ID', (string) \Illuminate\Support\Str::uuid()),
            'ip_address' => $request->ip(),
            'context' => [
                'method' => $request->method(),
                'status' => $response->getStatusCode(),
            ],
        ]);

        return $response;
    }
}
