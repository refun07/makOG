<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();

        if (! $user || ! $user->is_platform_admin) {
            return response()->json(['message' => 'Platform admin access is required.'], 403);
        }

        return $next($request);
    }
}

