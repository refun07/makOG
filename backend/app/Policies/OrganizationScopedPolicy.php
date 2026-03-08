<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;

class OrganizationScopedPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        return $this->canAccessOrganization($user, $organization->id);
    }

    public function view(User $user, mixed $model): bool
    {
        return $this->canAccessOrganization($user, (int) $model->organization_id);
    }

    public function create(User $user, Organization $organization): bool
    {
        return $this->canAccessOrganization($user, $organization->id);
    }

    public function update(User $user, mixed $model): bool
    {
        return $this->canAccessOrganization($user, (int) $model->organization_id);
    }

    public function delete(User $user, mixed $model): bool
    {
        return $this->canAccessOrganization($user, (int) $model->organization_id);
    }

    private function canAccessOrganization(User $user, int $organizationId): bool
    {
        if ($user->is_platform_admin) {
            return true;
        }

        return $user->organizations()->where('organizations.id', $organizationId)->exists();
    }
}
