<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\ProductResource;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Manages authenticated customer wishlists (`/api/v1/account/wishlist`).
 */
class WishlistController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $productIds = Wishlist::query()
            ->where('user_id', $request->user()->id)
            ->pluck('product_id');

        $products = Product::query()
            ->whereIn('id', $productIds)
            ->where('status', 'active')
            ->with(['category', 'brand', 'images', 'prices', 'variants.inventory', 'variants.product.prices'])
            ->get();

        return $this->success(
            data: ProductResource::collection($products),
            message: 'Wishlist retrieved.'
        );
    }

    public function toggle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ]);

        $userId = $request->user()->id;
        $product = Product::query()->where('status', 'active')->findOrFail($validated['product_id']);

        $existing = Wishlist::query()
            ->where('user_id', $userId)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $wishlisted = false;
        } else {
            Wishlist::query()->create([
                'user_id' => $userId,
                'product_id' => $product->id,
            ]);
            $wishlisted = true;
        }

        return $this->success(
            data: [
                'product_id' => $product->id,
                'wishlisted' => $wishlisted,
                'count' => Wishlist::query()->where('user_id', $userId)->count(),
            ],
            message: $wishlisted ? 'Added to wishlist.' : 'Removed from wishlist.'
        );
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        Wishlist::query()
            ->where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->delete();

        return $this->success(message: 'Removed from wishlist.');
    }
}
