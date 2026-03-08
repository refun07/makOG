<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;

class ResolveDashboardOrganization
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $organizationId = $request->header('X-Organization-ID');

        if ($organizationId) {
            $organization = Organization::query()->find($organizationId);
            $isMember = $organization && $organization->users()->where('users.id', $user->id)->exists();

            if (! $isMember && ! $user->is_platform_admin) {
                return response()->json(['message' => 'Organization access denied.'], 403);
            }
        } else {
            $organization = $user->organizations()->first();
        }

        if (! $organization && ! $user->is_platform_admin) {
            return response()->json(['message' => 'No organization resolved for this user.'], 422);
        }

        $request->attributes->set('organization_id', $organization?->id);
        $request->attributes->set('organization', $organization);

        return $next($request);
    }
}
