<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Catalog\StoreCategoryRequest;
use App\Http\Requests\Api\V1\Catalog\UpdateCategoryRequest;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Models\Category;
use App\Services\Catalog\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Admin CRUD controller for managing nested vehicle and spare-parts categories.
 */
class AdminCategoryController extends ApiController
{
    public function __construct(
        private readonly CategoryService $categoryService,
    ) {}

    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Category::class);

        $categories = Category::query()
            ->withCount('products')
            ->with('children')
            ->orderBy('sort_order')
            ->get();

        return $this->success(
            data: CategoryResource::collection($categories),
            message: 'Admin categories retrieved.'
        );
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        Gate::authorize('create', Category::class);

        $category = $this->categoryService->create($request->validated(), $request->user(), $request);

        return $this->success(
            data: new CategoryResource($category),
            message: 'Category created successfully.',
            status: 201
        );
    }

    public function show(Category $category): JsonResponse
    {
        Gate::authorize('viewAny', Category::class);

        return $this->success(
            data: new CategoryResource($category->load('children')->loadCount('products')),
            message: 'Category retrieved.'
        );
    }

    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        Gate::authorize('update', $category);

        $updated = $this->categoryService->update($category, $request->validated(), $request->user(), $request);

        return $this->success(
            data: new CategoryResource($updated),
            message: 'Category updated successfully.'
        );
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        Gate::authorize('delete', $category);

        $this->categoryService->delete($category, $request->user(), $request);

        return $this->success(message: 'Category deleted successfully.');
    }
}
