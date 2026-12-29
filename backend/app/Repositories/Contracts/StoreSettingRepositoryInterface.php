<?php

namespace App\Repositories\Contracts;

use App\Models\StoreSetting;
use Illuminate\Support\Collection;

/**
 * Abstraction for accessing store configuration records.
 * Allows caching or swapping persistence strategies without coupling services to Eloquent.
 */
interface StoreSettingRepositoryInterface
{
    /**
     * Retrieves all public-safe store settings keyed by setting key.
     *
     * @return Collection<string, mixed>
     */
    public function getPublicSettings(): Collection;

    /**
     * Finds a single setting by its unique key.
     */
    public function findByKey(string $key): ?StoreSetting;
}
