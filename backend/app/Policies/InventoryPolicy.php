<?php

namespace App\Policies;

use App\Models\Inventory;
use App\Models\User;

/**
 * Authorizes inventory inspection and stock-movement adjustments.
 */
class InventoryPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, 'inventory.manage');
    }

    public function adjust(User $user, Inventory $inventory): bool
    {
        return $this->hasPermission($user, 'inventory.manage');
    }
}
