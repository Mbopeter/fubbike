<?php

namespace App\Services\Catalog;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Price;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Orchestrates product catalog querying, creation, updating, archiving/deletion,
 * variant management, image uploads, authoritative pricing, and spare-parts fitment.
 */
class ProductService
{
    public function __construct(
        private readonly CategoryService $categoryService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Queries active storefront products with faceted filtering, parameterized search,
     * whitelisted sorting, and pagination without N+1 queries.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginateCatalog(array $filters, bool $includeAllStatuses = false): LengthAwarePaginator
    {
        $query = Product::query()
            ->with(['category', 'brand', 'images', 'variants.inventory', 'variants.product.prices', 'prices']);

        if (! $includeAllStatuses) {
            $query->where('products.status', 'active');
        } elseif (! empty($filters['status'])) {
            $query->where('products.status', $filters['status']);
        }

        if (! empty($filters['category'])) {
            $category = Category::query()->where('slug', $filters['category'])->first();
            if ($category) {
                $query->whereIn('products.category_id', $this->categoryService->getDescendantIds($category));
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if (! empty($filters['brand'])) {
            $brandSlugs = array_values(array_filter(array_map('trim', explode(',', (string) $filters['brand']))));
            $brandIds = Brand::query()->whereIn('slug', $brandSlugs)->pluck('id');
            if ($brandIds->isNotEmpty()) {
                $query->whereIn('products.brand_id', $brandIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if (! empty($filters['product_type'])) {
            $query->where('products.product_type', $filters['product_type']);
        }

        if (! empty($filters['condition'])) {
            $query->where('products.condition', $filters['condition']);
        }

        if (! empty($filters['featured'])) {
            $query->where('products.is_featured', true);
        }

        if (! empty($filters['best_seller'])) {
            $query->where('products.is_best_seller', true);
        }

        if (! empty($filters['in_stock'])) {
            $query->whereHas('variants', static function ($vQuery): void {
                $vQuery->where('is_active', true)
                    ->whereHas('inventory', static fn ($iQuery) => $iQuery->whereRaw('quantity_on_hand > quantity_reserved'));
            });
        }

        if (! empty($filters['on_sale'])) {
            $query->whereHas('prices', static function ($pQuery): void {
                $pQuery->where('is_active', true)
                    ->whereNotNull('sale_price')
                    ->whereColumn('sale_price', '<', 'regular_price');
            });
        }

        if (! empty($filters['compatible_with'])) {
            $vehicleId = Product::query()->where('slug', $filters['compatible_with'])->value('id');
            if ($vehicleId) {
                $query->whereHas('compatibleVehicles', static function ($vQuery) use ($vehicleId): void {
                    $vQuery->where('product_compatibilities.vehicle_product_id', $vehicleId);
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if (! empty($filters['q'])) {
            $term = '%'.mb_strtolower(trim((string) $filters['q'])).'%';
            $query->where(static function ($subQuery) use ($term): void {
                $subQuery->whereRaw('LOWER(products.name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(products.sku) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(products.short_description, \'\')) LIKE ?', [$term])
                    ->orWhereHas('variants', static fn ($vQuery) => $vQuery->whereRaw('LOWER(sku) LIKE ?', [$term]));
            });
        }

        if (isset($filters['min_price']) || isset($filters['max_price'])) {
            $minPrice = isset($filters['min_price']) ? (float) $filters['min_price'] : null;
            $maxPrice = isset($filters['max_price']) ? (float) $filters['max_price'] : null;
            $query->whereHas('prices', static function ($pQuery) use ($minPrice, $maxPrice): void {
                $pQuery->where('is_active', true);
                if ($minPrice !== null) {
                    $pQuery->whereRaw('CAST(COALESCE(sale_price, regular_price) AS DECIMAL(12,2)) >= ?', [$minPrice]);
                }
                if ($maxPrice !== null) {
                    $pQuery->whereRaw('CAST(COALESCE(sale_price, regular_price) AS DECIMAL(12,2)) <= ?', [$maxPrice]);
                }
            });
        }

        $sort = $filters['sort'] ?? 'newest';
        match ($sort) {
            'name_asc' => $query->orderBy('products.name', 'asc')->orderBy('products.id', 'asc'),
            'name_desc' => $query->orderBy('products.name', 'desc')->orderBy('products.id', 'desc'),
            'best_selling' => $query->orderByDesc('products.is_best_seller')->orderByDesc('products.id'),
            'price_asc', 'price_desc' => $query
                ->orderByRaw(
                    '(SELECT MIN(CAST(COALESCE(p.sale_price, p.regular_price) AS DECIMAL(12,2))) FROM prices p WHERE p.product_id = products.id AND p.is_active = true) '
                    .($sort === 'price_asc' ? 'ASC' : 'DESC')
                )
                ->orderBy('products.id', 'asc'),
            default => $query->orderByDesc('products.created_at')->orderByDesc('products.id'),
        };

        $perPage = (int) ($filters['per_page'] ?? 15);

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Creates a product with its initial variant(s), authoritative pricing, and initial stock.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, Request $request): Product
    {
        $slug = $data['slug'] ?? $this->uniqueSlug($data['name']);

        return DB::transaction(function () use ($data, $slug, $actor, $request): Product {
            $product = Product::query()->create([
                'category_id' => $data['category_id'],
                'brand_id' => $data['brand_id'] ?? null,
                'name' => $data['name'],
                'slug' => $slug,
                'sku' => $data['sku'],
                'product_type' => $data['product_type'],
                'condition' => $data['condition'] ?? 'new',
                'condition_notes' => $data['condition_notes'] ?? null,
                'short_description' => $data['short_description'] ?? null,
                'description' => $data['description'] ?? null,
                'specifications' => $data['specifications'] ?? null,
                'suitability_notes' => $data['suitability_notes'] ?? null,
                'assembly_required' => (bool) ($data['assembly_required'] ?? false),
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'is_best_seller' => (bool) ($data['is_best_seller'] ?? false),
                'status' => $data['status'] ?? 'draft',
            ]);

            // Base product price row
            Price::query()->create([
                'product_id' => $product->id,
                'product_variant_id' => null,
                'currency' => 'GBP',
                'regular_price' => $data['regular_price'],
                'sale_price' => $data['sale_price'] ?? null,
                'cost_price' => $data['cost_price'] ?? null,
                'is_active' => true,
            ]);

            $variantsInput = $data['variants'] ?? [[
                'sku' => $product->sku.'-STD',
                'name' => 'Standard',
                'attributes' => null,
                'weight_kg' => null,
                'is_default' => true,
                'initial_stock' => $data['initial_stock'] ?? 0,
            ]];

            $hasDefault = false;
            foreach ($variantsInput as $index => $variantData) {
                $isDefault = (bool) ($variantData['is_default'] ?? ($index === 0));
                if ($isDefault) {
                    $hasDefault = true;
                }

                $variant = ProductVariant::query()->create([
                    'product_id' => $product->id,
                    'sku' => $variantData['sku'],
                    'name' => $variantData['name'],
                    'attributes' => $variantData['attributes'] ?? null,
                    'weight_kg' => $variantData['weight_kg'] ?? null,
                    'is_default' => $isDefault,
                    'is_active' => true,
                ]);

                $initialStock = (int) ($variantData['initial_stock'] ?? 0);
                Inventory::query()->create([
                    'product_variant_id' => $variant->id,
                    'quantity_on_hand' => $initialStock,
                    'quantity_reserved' => 0,
                    'warehouse_location' => $data['warehouse_location'] ?? null,
                ]);

                if ($initialStock > 0) {
                    StockMovement::query()->create([
                        'product_variant_id' => $variant->id,
                        'user_id' => $actor->id,
                        'movement_type' => 'restock',
                        'quantity_change' => $initialStock,
                        'balance_after' => $initialStock,
                        'reference_type' => Product::class,
                        'reference_id' => $product->id,
                        'notes' => 'Initial stock on product creation.',
                    ]);
                }
            }

            if (! $hasDefault && $firstVariant = $product->variants()->first()) {
                $firstVariant->update(['is_default' => true]);
            }

            $this->auditLogService->record(
                action: 'product.created',
                auditableType: Product::class,
                auditableId: $product->id,
                actor: $actor,
                newValues: $product->only(['name', 'slug', 'sku', 'status']),
                request: $request
            );

            return $product->load(['category', 'brand', 'images', 'variants.inventory', 'variants.product.prices', 'prices']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data, User $actor, Request $request): Product
    {
        $oldValues = $product->only(['name', 'slug', 'sku', 'status', 'category_id', 'brand_id']);

        DB::transaction(function () use ($product, $data, $oldValues, $actor, $request): void {
            $product->update($data);

            $this->auditLogService->record(
                action: 'product.updated',
                auditableType: Product::class,
                auditableId: $product->id,
                actor: $actor,
                oldValues: $oldValues,
                newValues: $product->only(['name', 'slug', 'sku', 'status', 'category_id', 'brand_id']),
                request: $request
            );
        });

        return $product->fresh(['category', 'brand', 'images', 'variants.inventory', 'variants.product.prices', 'prices']);
    }

    public function archive(Product $product, User $actor, Request $request): Product
    {
        return $this->update($product, ['status' => 'archived'], $actor, $request);
    }

    public function delete(Product $product, User $actor, Request $request): void
    {
        DB::transaction(function () use ($product, $actor, $request): void {
            // Archive before soft-deleting so restored/historical queries know it is inactive.
            if ($product->status !== 'archived') {
                $product->update(['status' => 'archived']);
            }

            $this->auditLogService->record(
                action: 'product.deleted',
                auditableType: Product::class,
                auditableId: $product->id,
                actor: $actor,
                oldValues: $product->only(['name', 'sku', 'status']),
                request: $request
            );

            $product->delete();
        });
    }

    /**
     * Adds a variant with optional variant-level pricing and inventory inside a transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function addVariant(Product $product, array $data, User $actor, Request $request): ProductVariant
    {
        return DB::transaction(function () use ($product, $data, $actor, $request): ProductVariant {
            if (! empty($data['is_default'])) {
                $product->variants()->update(['is_default' => false]);
            }

            $variant = ProductVariant::query()->create([
                'product_id' => $product->id,
                'sku' => $data['sku'],
                'name' => $data['name'],
                'attributes' => $data['attributes'] ?? null,
                'weight_kg' => $data['weight_kg'] ?? null,
                'is_default' => (bool) ($data['is_default'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            if (isset($data['regular_price'])) {
                Price::query()->create([
                    'product_id' => $product->id,
                    'product_variant_id' => $variant->id,
                    'currency' => 'GBP',
                    'regular_price' => $data['regular_price'],
                    'sale_price' => $data['sale_price'] ?? null,
                    'is_active' => true,
                ]);
            }

            $initialStock = (int) ($data['initial_stock'] ?? 0);
            Inventory::query()->create([
                'product_variant_id' => $variant->id,
                'quantity_on_hand' => $initialStock,
                'quantity_reserved' => 0,
                'low_stock_threshold' => (int) ($data['low_stock_threshold'] ?? 3),
                'allow_preorder' => (bool) ($data['allow_preorder'] ?? false),
                'preorder_eta' => $data['preorder_eta'] ?? null,
                'warehouse_location' => $data['warehouse_location'] ?? null,
            ]);

            if ($initialStock > 0) {
                StockMovement::query()->create([
                    'product_variant_id' => $variant->id,
                    'user_id' => $actor->id,
                    'movement_type' => 'restock',
                    'quantity_change' => $initialStock,
                    'balance_after' => $initialStock,
                    'reference_type' => ProductVariant::class,
                    'reference_id' => $variant->id,
                    'notes' => 'Initial stock on variant creation.',
                ]);
            }

            $this->auditLogService->record(
                action: 'variant.created',
                auditableType: ProductVariant::class,
                auditableId: $variant->id,
                actor: $actor,
                newValues: $variant->only(['product_id', 'sku', 'name']),
                request: $request
            );

            return $variant->load(['inventory', 'product.prices']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function updateVariant(Product $product, ProductVariant $variant, array $data, User $actor, Request $request): ProductVariant
    {
        if ($variant->product_id !== $product->id) {
            throw ValidationException::withMessages([
                'variant' => ['The specified variant does not belong to this product.'],
            ]);
        }

        DB::transaction(function () use ($product, $variant, $data, $actor, $request): void {
            if (! empty($data['is_default'])) {
                $product->variants()->where('id', '!=', $variant->id)->update(['is_default' => false]);
            }

            $old = $variant->only(['sku', 'name', 'is_default', 'is_active']);
            $variant->update($data);

            $this->auditLogService->record(
                action: 'variant.updated',
                auditableType: ProductVariant::class,
                auditableId: $variant->id,
                actor: $actor,
                oldValues: $old,
                newValues: $variant->only(['sku', 'name', 'is_default', 'is_active']),
                request: $request
            );
        });

        return $variant->fresh(['inventory', 'product.prices']);
    }

    /**
     * Replaces the active pricing record for a product or specific variant.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function updatePricing(Product $product, array $data, User $actor, Request $request): Price
    {
        $variantId = $data['product_variant_id'] ?? null;
        if ($variantId !== null && ! $product->variants()->where('id', $variantId)->exists()) {
            throw ValidationException::withMessages([
                'product_variant_id' => ['The selected variant does not belong to this product.'],
            ]);
        }

        return DB::transaction(function () use ($product, $variantId, $data, $actor, $request): Price {
            $scopeQuery = Price::query()
                ->where('product_id', $product->id)
                ->where('is_active', true);

            if ($variantId === null) {
                $scopeQuery->whereNull('product_variant_id');
            } else {
                $scopeQuery->where('product_variant_id', $variantId);
            }

            $scopeQuery->update(['is_active' => false]);

            $price = Price::query()->create([
                'product_id' => $product->id,
                'product_variant_id' => $variantId,
                'currency' => strtoupper((string) ($data['currency'] ?? 'GBP')),
                'regular_price' => $data['regular_price'],
                'sale_price' => $data['sale_price'] ?? null,
                'cost_price' => $data['cost_price'] ?? null,
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            $this->auditLogService->record(
                action: 'price.updated',
                auditableType: Price::class,
                auditableId: $price->id,
                actor: $actor,
                newValues: $price->only(['product_id', 'product_variant_id', 'regular_price', 'sale_price']),
                request: $request
            );

            return $price;
        });
    }

    /**
     * Securely stores an uploaded product image using a randomized UUID filename.
     *
     * @param  array<string, mixed>  $meta
     *
     * @throws ValidationException
     */
    public function uploadImage(Product $product, UploadedFile $file, array $meta, User $actor, Request $request): ProductImage
    {
        $variantId = $meta['product_variant_id'] ?? null;
        if ($variantId !== null && ! $product->variants()->where('id', $variantId)->exists()) {
            throw ValidationException::withMessages([
                'product_variant_id' => ['The selected variant does not belong to this product.'],
            ]);
        }

        $extension = $file->guessExtension() ?: 'jpg';
        $filename = Str::uuid()->toString().'.'.$extension;
        $storedPath = $file->storeAs("products/{$product->id}", $filename, 'public');

        return DB::transaction(function () use ($product, $variantId, $storedPath, $meta, $actor, $request): ProductImage {
            $isPrimary = (bool) ($meta['is_primary'] ?? ! $product->images()->where('is_primary', true)->exists());
            if ($isPrimary) {
                $product->images()->update(['is_primary' => false]);
            }

            $image = ProductImage::query()->create([
                'product_id' => $product->id,
                'product_variant_id' => $variantId,
                'path' => $storedPath,
                'alt_text' => $meta['alt_text'] ?? $product->name,
                'sort_order' => (int) ($meta['sort_order'] ?? ($product->images()->max('sort_order') + 1)),
                'is_primary' => $isPrimary,
            ]);

            $this->auditLogService->record(
                action: 'product_image.uploaded',
                auditableType: ProductImage::class,
                auditableId: $image->id,
                actor: $actor,
                newValues: ['product_id' => $product->id, 'path' => $storedPath],
                request: $request
            );

            return $image;
        });
    }

    /**
     * @throws ValidationException
     */
    public function deleteImage(Product $product, ProductImage $image, User $actor, Request $request): void
    {
        if ($image->product_id !== $product->id) {
            throw ValidationException::withMessages([
                'image' => ['The specified image does not belong to this product.'],
            ]);
        }

        DB::transaction(function () use ($product, $image, $actor, $request): void {
            $path = $image->path;
            $wasPrimary = $image->is_primary;

            $this->auditLogService->record(
                action: 'product_image.deleted',
                auditableType: ProductImage::class,
                auditableId: $image->id,
                actor: $actor,
                oldValues: ['product_id' => $product->id, 'path' => $path],
                request: $request
            );

            $image->delete();

            if ($wasPrimary && $next = $product->images()->orderBy('sort_order')->first()) {
                $next->update(['is_primary' => true]);
            }

            if ($path && ! str_starts_with($path, 'placeholders/')) {
                Storage::disk('public')->delete($path);
            }
        });
    }

    /**
     * @param  list<array{part_product_id: int, fitment_notes?: string|null}>  $compatibilities
     *
     * @throws ValidationException
     */
    public function syncCompatibilities(Product $vehicle, array $compatibilities, User $actor, Request $request): Product
    {
        $syncPayload = [];
        foreach ($compatibilities as $item) {
            $partId = (int) $item['part_product_id'];
            if ($partId === $vehicle->id) {
                throw ValidationException::withMessages([
                    'compatibilities' => ['A product cannot be marked compatible with itself.'],
                ]);
            }
            $syncPayload[$partId] = ['fitment_notes' => $item['fitment_notes'] ?? null];
        }

        DB::transaction(function () use ($vehicle, $syncPayload, $actor, $request): void {
            $vehicle->compatibleParts()->sync($syncPayload);

            $this->auditLogService->record(
                action: 'product.compatibilities_synced',
                auditableType: Product::class,
                auditableId: $vehicle->id,
                actor: $actor,
                newValues: ['part_ids' => array_keys($syncPayload)],
                request: $request
            );
        });

        return $vehicle->fresh('compatibleParts');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 2;

        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
