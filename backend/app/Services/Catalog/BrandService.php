<?php

namespace App\Services\Catalog;

use App\Models\Brand;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Manages original/portfolio brand CRUD operations with audit logging.
 */
class BrandService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, Request $request): Brand
    {
        $data['slug'] = $data['slug'] ?? $this->uniqueSlug($data['name']);

        return DB::transaction(function () use ($data, $actor, $request): Brand {
            $brand = Brand::query()->create($data);

            $this->auditLogService->record(
                action: 'brand.created',
                auditableType: Brand::class,
                auditableId: $brand->id,
                actor: $actor,
                newValues: $brand->only(['name', 'slug', 'is_featured', 'is_active']),
                request: $request
            );

            return $brand;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Brand $brand, array $data, User $actor, Request $request): Brand
    {
        $oldValues = $brand->only(['name', 'slug', 'is_featured', 'is_active']);

        DB::transaction(function () use ($brand, $data, $oldValues, $actor, $request): void {
            $brand->update($data);

            $this->auditLogService->record(
                action: 'brand.updated',
                auditableType: Brand::class,
                auditableId: $brand->id,
                actor: $actor,
                oldValues: $oldValues,
                newValues: $brand->only(['name', 'slug', 'is_featured', 'is_active']),
                request: $request
            );
        });

        return $brand->fresh();
    }

    public function delete(Brand $brand, User $actor, Request $request): void
    {
        DB::transaction(function () use ($brand, $actor, $request): void {
            $this->auditLogService->record(
                action: 'brand.deleted',
                auditableType: Brand::class,
                auditableId: $brand->id,
                actor: $actor,
                oldValues: $brand->only(['name', 'slug']),
                request: $request
            );

            $brand->delete();
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 2;

        while (Brand::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
