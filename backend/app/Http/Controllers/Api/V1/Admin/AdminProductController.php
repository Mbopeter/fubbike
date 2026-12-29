<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Catalog\ProductFilterRequest;
use App\Http\Requests\Api\V1\Catalog\StoreProductRequest;
use App\Http\Requests\Api\V1\Catalog\StoreVariantRequest;
use App\Http\Requests\Api\V1\Catalog\SyncCompatibilitiesRequest;
use App\Http\Requests\Api\V1\Catalog\UpdatePricingRequest;
use App\Http\Requests\Api\V1\Catalog\UpdateProductRequest;
use App\Http\Requests\Api\V1\Catalog\UpdateVariantRequest;
use App\Http\Requests\Api\V1\Catalog\UploadProductImageRequest;
use App\Http\Resources\Api\V1\ProductImageResource;
use App\Http\Resources\Api\V1\ProductResource;
use App\Http\Resources\Api\V1\ProductVariantResource;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\Catalog\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Admin controller for full product, variant, image, pricing, and compatibility management.
 */
class AdminProductController extends ApiController
{
    public function __construct(
        private readonly ProductService $productService,
    ) {}

    public function index(ProductFilterRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Product::class);

        $paginator = $this->productService->paginateCatalog($request->validated(), includeAllStatuses: true);

        return $this->success(
            data: ProductResource::collection($paginator->items()),
            message: 'Admin products retrieved.',
            meta: [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ]
        );
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        Gate::authorize('create', Product::class);

        $product = $this->productService->create($request->validated(), $request->user(), $request);

        return $this->success(
            data: new ProductResource($product),
            message: 'Product created successfully.',
            status: 201
        );
    }

    public function show(Product $product): JsonResponse
    {
        Gate::authorize('view', $product);

        $product->load(['category', 'brand', 'images', 'prices', 'variants.inventory', 'variants.product.prices', 'compatibleParts', 'compatibleVehicles']);

        return $this->success(
            data: new ProductResource($product),
            message: 'Admin product retrieved.'
        );
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        Gate::authorize('update', $product);

        $updated = $this->productService->update($product, $request->validated(), $request->user(), $request);

        return $this->success(
            data: new ProductResource($updated),
            message: 'Product updated successfully.'
        );
    }

    public function archive(Request $request, Product $product): JsonResponse
    {
        Gate::authorize('update', $product);

        $archived = $this->productService->archive($product, $request->user(), $request);

        return $this->success(
            data: new ProductResource($archived),
            message: 'Product archived successfully.'
        );
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        Gate::authorize('delete', $product);

        $this->productService->delete($product, $request->user(), $request);

        return $this->success(message: 'Product deleted successfully.');
    }

    public function storeVariant(StoreVariantRequest $request, Product $product): JsonResponse
    {
        Gate::authorize('update', $product);

        $variant = $this->productService->addVariant($product, $request->validated(), $request->user(), $request);

        return $this->success(
            data: new ProductVariantResource($variant),
            message: 'Product variant created successfully.',
            status: 201
        );
    }

    public function updateVariant(UpdateVariantRequest $request, Product $product, ProductVariant $variant): JsonResponse
    {
        Gate::authorize('update', $product);

        $updated = $this->productService->updateVariant($product, $variant, $request->validated(), $request->user(), $request);

        return $this->success(
            data: new ProductVariantResource($updated),
            message: 'Product variant updated successfully.'
        );
    }

    public function updatePricing(UpdatePricingRequest $request, Product $product): JsonResponse
    {
        Gate::authorize('update', $product);

        $price = $this->productService->updatePricing($product, $request->validated(), $request->user(), $request);

        return $this->success(
            data: [
                'id' => $price->id,
                'product_id' => $price->product_id,
                'product_variant_id' => $price->product_variant_id,
                'currency' => $price->currency,
                'regular_price' => (string) $price->regular_price,
                'sale_price' => $price->sale_price !== null ? (string) $price->sale_price : null,
                'is_active' => (bool) $price->is_active,
            ],
            message: 'Product pricing updated successfully.'
        );
    }

    public function uploadImage(UploadProductImageRequest $request, Product $product): JsonResponse
    {
        Gate::authorize('update', $product);

        $image = $this->productService->uploadImage(
            product: $product,
            file: $request->file('image'),
            meta: $request->validated(),
            actor: $request->user(),
            request: $request
        );

        return $this->success(
            data: new ProductImageResource($image),
            message: 'Product image uploaded successfully.',
            status: 201
        );
    }

    public function destroyImage(Request $request, Product $product, ProductImage $image): JsonResponse
    {
        Gate::authorize('update', $product);

        $this->productService->deleteImage($product, $image, $request->user(), $request);

        return $this->success(message: 'Product image deleted successfully.');
    }

    public function syncCompatibilities(SyncCompatibilitiesRequest $request, Product $product): JsonResponse
    {
        Gate::authorize('update', $product);

        $updated = $this->productService->syncCompatibilities(
            vehicle: $product,
            compatibilities: $request->validated('compatibilities'),
            actor: $request->user(),
            request: $request
        );

        return $this->success(
            data: new ProductResource($updated),
            message: 'Product compatibilities updated successfully.'
        );
    }
}
