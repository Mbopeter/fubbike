<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\BrandResource;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public read-only brand directory endpoints.
 */
class BrandController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Brand::query()
            ->where('is_active', true)
            ->withCount(['products' => static fn ($q) => $q->where('status', 'active')])
            ->orderBy('name');

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        return $this->success(
            data: BrandResource::collection($query->get()),
            message: 'Brands retrieved.'
        );
    }

    public function show(string $slug): JsonResponse
    {
        $brand = Brand::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->withCount(['products' => static fn ($q) => $q->where('status', 'active')])
            ->firstOrFail();

        return $this->success(
            data: new BrandResource($brand),
            message: 'Brand details retrieved.'
        );
    }
}
