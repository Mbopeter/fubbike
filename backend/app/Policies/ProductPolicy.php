<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/**
 * Authorizes viewing and managing products, variants, images, pricing, and compatibilities.
 */
class ProductPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, 'products.view') || $this->hasPermission($user, 'products.manage');
    }

    public function view(User $user, Product $product): bool
    {
        return $this->hasPermission($user, 'products.view') || $this->hasPermission($user, 'products.manage');
    }

    public function create(User $user): bool
    {
        return $this->hasPermission($user, 'products.manage');
    }

    public function update(User $user, Product $product): bool
    {
        return $this->hasPermission($user, 'products.manage');
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->hasPermission($user, 'products.manage');
    }
}
