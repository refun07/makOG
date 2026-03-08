<?php

namespace App\Http\Middleware;

use App\Services\Auth\MerchantApiKeyService;
use Closure;
use Illuminate\Http\Request;

class MerchantApiKeyAuth
{
    public function __construct(private readonly MerchantApiKeyService $apiKeyService)
    {
    }

    public function handle(Request $request, Closure $next): mixed
    {
        $token = $request->bearerToken() ?: $request->header('X-API-Key');

        if (! $token) {
            return response()->json(['message' => 'Merchant API key is required.'], 401);
        }

        $apiKey = $this->apiKeyService->findActiveBySecret($token);

        if (! $apiKey) {
            return response()->json(['message' => 'Invalid or revoked API key.'], 401);
        }

        $apiKey->forceFill(['last_used_at' => now()])->save();

        $request->attributes->set('organization_id', $apiKey->organization_id);
        $request->attributes->set('merchant_api_key_id', $apiKey->id);
        $request->attributes->set('merchant_api_key_prefix', $apiKey->key_prefix);

        return $next($request);
    }
}
