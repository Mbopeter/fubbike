<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Catalog\ProductFilterRequest;
use App\Http\Resources\Api\V1\ProductResource;
use App\Models\Product;
use App\Services\Catalog\ProductService;
use Illuminate\Http\JsonResponse;

/**
 * Public storefront product listing, filtering, sorting, detail, and related endpoints.
 */
class ProductController extends ApiController
{
    public function __construct(
        private readonly ProductService $productService,
    ) {}

    public function index(ProductFilterRequest $request): JsonResponse
    {
        $paginator = $this->productService->paginateCatalog($request->validated(), includeAllStatuses: false);

        return $this->success(
            data: ProductResource::collection($paginator->items()),
            message: 'Products retrieved.',
            meta: [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ]
        );
    }

    /**
     * Loads a single active product dynamically by either its unique slug or numeric ID.
     */
    public function show(string $identifier): JsonResponse
    {
        $product = $this->findActiveByIdentifier($identifier, withRelations: true);

        return $this->success(
            data: new ProductResource($product),
            message: 'Product details retrieved.'
        );
    }

    /**
     * Returns up to 4 active related products in the same category or product type,
     * excluding the current product.
     */
    public function related(string $identifier): JsonResponse
    {
        $product = $this->findActiveByIdentifier($identifier, withRelations: false);

        $related = Product::query()
            ->where('status', 'active')
            ->where('id', '!=', $product->id)
            ->where(static function ($q) use ($product): void {
                $q->where('category_id', $product->category_id)
                    ->orWhere('product_type', $product->product_type);
            })
            ->with(['category', 'brand', 'images', 'prices', 'variants.inventory', 'variants.product.prices'])
            ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$product->category_id])
            ->orderByDesc('is_best_seller')
            ->limit(4)
            ->get();

        return $this->success(
            data: ProductResource::collection($related),
            message: 'Related products retrieved.'
        );
    }

    private function findActiveByIdentifier(string $identifier, bool $withRelations): Product
    {
        $query = Product::query()->where('status', 'active');

        if (ctype_digit($identifier)) {
            $query->where('id', (int) $identifier);
        } else {
            $query->where('slug', $identifier);
        }

        if ($withRelations) {
            $query->with([
                'category.parent.parent',
                'brand',
                'images',
                'prices',
                'variants' => static fn ($q) => $q->where('is_active', true),
                'variants.inventory',
                'variants.product.prices',
                'compatibleParts' => static fn ($q) => $q->where('status', 'active'),
                'compatibleVehicles' => static fn ($q) => $q->where('status', 'active'),
            ]);
        }

        return $query->firstOrFail();
    }
}
