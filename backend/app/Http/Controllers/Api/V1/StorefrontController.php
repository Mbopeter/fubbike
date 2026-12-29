<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\BrandResource;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Http\Resources\Api\V1\ProductResource;
use App\Models\Brand;
use App\Repositories\Contracts\StoreSettingRepositoryInterface;
use App\Services\Catalog\CategoryService;
use App\Services\Catalog\ProductService;
use Illuminate\Http\JsonResponse;

/**
 * Composite public storefront endpoint consolidating initial homepage
 * and shell bootstrap queries into a single low-latency HTTP roundtrip.
 */
class StorefrontController extends ApiController
{
    public function __construct(
        private readonly CategoryService $categoryService,
        private readonly ProductService $productService,
        private readonly StoreSettingRepositoryInterface $settingsRepository,
    ) {}

    /**
     * Returns categories, featured items, best sellers, special offers,
     * featured brands, and public store settings in one consolidated payload.
     */
    public function home(): JsonResponse
    {
        $categories = $this->categoryService->getPublicTree();
        $featured = $this->productService->paginateCatalog(['featured' => true, 'per_page' => 4], includeAllStatuses: false);
        $bestSellers = $this->productService->paginateCatalog(['best_seller' => true, 'per_page' => 4], includeAllStatuses: false);
        $allProducts = $this->productService->paginateCatalog(['per_page' => 12], includeAllStatuses: false);

        // Identify discounted or warehouse-deal items using the model's authoritative pricing helper.
        $specialOffers = collect($allProducts->items())
            ->filter(static function ($product): bool {
                if ($product->condition === 'warehouse_deal') {
                    return true;
                }

                $defaultVariant = $product->variants->firstWhere('is_default', true)
                    ?? $product->variants->first();
                $price = $product->resolveActivePrice($defaultVariant);

                return $price !== null && ($price['discount_percent'] ?? 0) > 0;
            })
            ->take(4)
            ->values();

        $brands = Brand::query()
            ->where('is_active', true)
            ->where('is_featured', true)
            ->withCount(['products' => static fn ($q) => $q->where('status', 'active')])
            ->orderBy('name')
            ->get();

        return $this->success(
            data: [
                'categories' => CategoryResource::collection($categories),
                'featured' => ProductResource::collection($featured->items()),
                'best_sellers' => ProductResource::collection($bestSellers->items()),
                'special_offers' => ProductResource::collection($specialOffers),
                'brands' => BrandResource::collection($brands),
                'settings' => $this->settingsRepository->getPublicSettings(),
            ],
            message: 'Storefront bootstrap payload retrieved.'
        );
    }
}
