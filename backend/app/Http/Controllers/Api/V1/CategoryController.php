<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\CategoryResource;
use App\Models\Category;
use App\Services\Catalog\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public read-only category and nested spare-parts taxonomy endpoints.
 */
class CategoryController extends ApiController
{
    public function __construct(
        private readonly CategoryService $categoryService,
    ) {}

    /**
     * Lists active categories as a nested tree (`?tree=1`, default) or flat list.
     */
    public function index(Request $request): JsonResponse
    {
        if ($request->boolean('tree', true)) {
            $categories = $this->categoryService->getPublicTree();

            return $this->success(
                data: CategoryResource::collection($categories),
                message: 'Category tree retrieved.'
            );
        }

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return $this->success(
            data: CategoryResource::collection($categories),
            message: 'Categories retrieved.'
        );
    }

    /**
     * Retrieves a single active category with breadcrumb ancestors and direct children.
     */
    public function show(string $slug): JsonResponse
    {
        $category = Category::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with(['children' => static fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->firstOrFail();

        $ancestors = [];
        $cursor = $category->parent;
        while ($cursor) {
            array_unshift($ancestors, [
                'id' => $cursor->id,
                'name' => $cursor->name,
                'slug' => $cursor->slug,
            ]);
            $cursor = $cursor->parent;
        }

        return $this->success(
            data: [
                'category' => new CategoryResource($category),
                'ancestors' => $ancestors,
            ],
            message: 'Category details retrieved.'
        );
    }
}
