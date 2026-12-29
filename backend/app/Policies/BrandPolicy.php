<?php

namespace App\Policies;

use App\Models\Brand;
use App\Models\User;

/**
 * Authorizes administrative CRUD operations on catalog brands.
 */
class BrandPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, 'brands.manage') || $this->hasPermission($user, 'products.view');
    }

    public function create(User $user): bool
    {
        return $this->hasPermission($user, 'brands.manage');
    }

    public function update(User $user, Brand $brand): bool
    {
        return $this->hasPermission($user, 'brands.manage');
    }

    public function delete(User $user, Brand $brand): bool
    {
        return $this->hasPermission($user, 'brands.manage');
    }
}
