<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

/**
 * Authorizes Super Admin management of RBAC roles and permissions.
 */
class RolePolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, 'roles.manage');
    }

    public function update(User $user, Role $role): bool
    {
        return $this->hasPermission($user, 'roles.manage');
    }
}
