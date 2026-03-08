<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;

abstract class Controller
{
    use AuthorizesRequests;
    use ValidatesRequests;

    protected function organizationId(Request $request): int
    {
        return (int) $request->attributes->get('organization_id');
    }

    protected function organization(Request $request): ?Organization
    {
        return $request->attributes->get('organization');
    }
}
