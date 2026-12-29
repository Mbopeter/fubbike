<?php

namespace App\Services\Catalog;

use App\Models\Category;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Manages hierarchical categories (vehicles, gear, and 3-level spare-parts trees)
 * while preventing circular parent references and broken foreign-key deletions.
 */
class CategoryService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Returns top-level active categories with up to 3 levels of active nested children.
     *
     * @return Collection<int, Category>
     */
    public function getPublicTree(): Collection
    {
        return Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->with([
                'children' => static fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
                'children.children' => static fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
                'children.children.children' => static fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
            ])
            ->get();
    }

    /**
     * Collects a category's ID along with all descendant IDs for inclusive catalog filtering.
     *
     * @return list<int>
     */
    public function getDescendantIds(Category $category): array
    {
        $all = Category::query()->get(['id', 'parent_id'])->groupBy('parent_id');
        $ids = [$category->id];
        $queue = [$category->id];

        while ($queue !== []) {
            $currentId = array_shift($queue);
            foreach ($all->get($currentId, collect()) as $child) {
                $ids[] = $child->id;
                $queue[] = $child->id;
            }
        }

        return $ids;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, Request $request): Category
    {
        $data['slug'] = $data['slug'] ?? $this->uniqueSlug($data['name']);

        $category = DB::transaction(function () use ($data, $actor, $request): Category {
            $category = Category::query()->create($data);

            $this->auditLogService->record(
                action: 'category.created',
                auditableType: Category::class,
                auditableId: $category->id,
                actor: $actor,
                newValues: $category->only(['name', 'slug', 'parent_id', 'type']),
                request: $request
            );

            return $category;
        });

        return $category->load('children');
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function update(Category $category, array $data, User $actor, Request $request): Category
    {
        if (array_key_exists('parent_id', $data) && $data['parent_id'] !== null) {
            $newParentId = (int) $data['parent_id'];
            // Prevent self-parenting or assigning a descendant as parent (cycle prevention).
            if (in_array($newParentId, $this->getDescendantIds($category), true)) {
                throw ValidationException::withMessages([
                    'parent_id' => ['A category cannot be assigned to itself or one of its descendants.'],
                ]);
            }
        }

        $oldValues = $category->only(['name', 'slug', 'parent_id', 'type', 'is_active']);

        DB::transaction(function () use ($category, $data, $oldValues, $actor, $request): void {
            $category->update($data);

            $this->auditLogService->record(
                action: 'category.updated',
                auditableType: Category::class,
                auditableId: $category->id,
                actor: $actor,
                oldValues: $oldValues,
                newValues: $category->only(['name', 'slug', 'parent_id', 'type', 'is_active']),
                request: $request
            );
        });

        return $category->fresh('children');
    }

    /**
     * @throws ValidationException
     */
    public function delete(Category $category, User $actor, Request $request): void
    {
        if ($category->children()->exists()) {
            throw ValidationException::withMessages([
                'category' => ['Cannot delete a category that still has subcategories. Reassign or remove subcategories first.'],
            ]);
        }

        if ($category->products()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'category' => ['Cannot delete a category that still has assigned products.'],
            ]);
        }

        DB::transaction(function () use ($category, $actor, $request): void {
            $this->auditLogService->record(
                action: 'category.deleted',
                auditableType: Category::class,
                auditableId: $category->id,
                actor: $actor,
                oldValues: $category->only(['name', 'slug', 'type']),
                request: $request
            );

            $category->delete();
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 2;

        while (Category::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
