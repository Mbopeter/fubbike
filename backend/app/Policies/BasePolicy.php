<?php

namespace App\Policies;

use App\Models\User;

/**
 * Base authorization policy providing reusable RBAC permission lookups.
 */
abstract class BasePolicy
{
    /**
     * Checks whether the authenticated active user holds a specific permission slug
     * through any of their assigned roles.
     */
    protected function hasPermission(User $user, string $permissionSlug): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $user->roles()
            ->whereHas('permissions', static fn ($query) => $query->where('slug', $permissionSlug))
            ->exists();
    }
}
