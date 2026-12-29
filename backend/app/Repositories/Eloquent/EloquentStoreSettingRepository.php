<?php

namespace App\Repositories\Eloquent;

use App\Models\StoreSetting;
use App\Repositories\Contracts\StoreSettingRepositoryInterface;
use Illuminate\Support\Collection;

/**
 * Eloquent-backed repository for `store_settings`.
 */
class EloquentStoreSettingRepository implements StoreSettingRepositoryInterface
{
    public function getPublicSettings(): Collection
    {
        return StoreSetting::query()
            ->where('is_public', true)
            ->pluck('value', 'key');
    }

    public function findByKey(string $key): ?StoreSetting
    {
        return StoreSetting::query()
            ->where('key', $key)
            ->first();
    }
}
