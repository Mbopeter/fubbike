<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

/**
 * Authorizes administrative CRUD operations on catalog categories.
 */
class CategoryPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, 'categories.manage') || $this->hasPermission($user, 'products.view');
    }

    public function create(User $user): bool
    {
        return $this->hasPermission($user, 'categories.manage');
    }

    public function update(User $user, Category $category): bool
    {
        return $this->hasPermission($user, 'categories.manage');
    }

    public function delete(User $user, Category $category): bool
    {
        return $this->hasPermission($user, 'categories.manage');
    }
}
