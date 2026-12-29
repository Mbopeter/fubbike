<?php

namespace App\Policies;

use App\Models\StoreSetting;
use App\Models\User;

/**
 * Authorizes administrative inspection and updates to `store_settings`.
 */
class StoreSettingPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, 'settings.manage');
    }

    public function update(User $user, StoreSetting $setting): bool
    {
        return $this->hasPermission($user, 'settings.manage');
    }
}
