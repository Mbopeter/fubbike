<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Catalog\StoreBrandRequest;
use App\Http\Requests\Api\V1\Catalog\UpdateBrandRequest;
use App\Http\Resources\Api\V1\BrandResource;
use App\Models\Brand;
use App\Services\Catalog\BrandService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Admin CRUD controller for original/portfolio brands.
 */
class AdminBrandController extends ApiController
{
    public function __construct(
        private readonly BrandService $brandService,
    ) {}

    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Brand::class);

        $brands = Brand::query()->withCount('products')->orderBy('name')->get();

        return $this->success(
            data: BrandResource::collection($brands),
            message: 'Admin brands retrieved.'
        );
    }

    public function store(StoreBrandRequest $request): JsonResponse
    {
        Gate::authorize('create', Brand::class);

        $brand = $this->brandService->create($request->validated(), $request->user(), $request);

        return $this->success(
            data: new BrandResource($brand),
            message: 'Brand created successfully.',
            status: 201
        );
    }

    public function show(Brand $brand): JsonResponse
    {
        Gate::authorize('viewAny', Brand::class);

        return $this->success(
            data: new BrandResource($brand->loadCount('products')),
            message: 'Brand retrieved.'
        );
    }

    public function update(UpdateBrandRequest $request, Brand $brand): JsonResponse
    {
        Gate::authorize('update', $brand);

        $updated = $this->brandService->update($brand, $request->validated(), $request->user(), $request);

        return $this->success(
            data: new BrandResource($updated),
            message: 'Brand updated successfully.'
        );
    }

    public function destroy(Request $request, Brand $brand): JsonResponse
    {
        Gate::authorize('delete', $brand);

        $this->brandService->delete($brand, $request->user(), $request);

        return $this->success(message: 'Brand deleted successfully.');
    }
}
