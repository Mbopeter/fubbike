<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public product review listing and authenticated customer review submission.
 * Never exposes reviewer email addresses in public responses.
 */
class ProductReviewController extends ApiController
{
    /**
     * Returns approved reviews and aggregated rating summary for an active product.
     */
    public function index(string $identifier): JsonResponse
    {
        $product = $this->findActiveProduct($identifier);

        $reviews = Review::query()
            ->where('product_id', $product->id)
            ->where('status', 'approved')
            ->with(['user:id,name'])
            ->latest('created_at')
            ->limit(25)
            ->get();

        $average = $reviews->isNotEmpty() ? round((float) $reviews->avg('rating'), 1) : null;

        return $this->success(
            data: [
                'average_rating' => $average,
                'review_count' => $reviews->count(),
                'reviews' => $reviews->map(fn (Review $r): array => $this->formatReview($r))->values(),
            ],
            message: 'Product reviews retrieved.'
        );
    }

    /**
     * Stores or updates an authenticated customer review for an active product,
     * tagging verified buyers automatically based on paid order history.
     */
    public function store(Request $request, string $identifier): JsonResponse
    {
        $product = $this->findActiveProduct($identifier);
        $user = $request->user();

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'body' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        // Determine verified purchase status strictly from persisted paid orders.
        $paidOrder = Order::query()
            ->where('user_id', $user->id)
            ->where('payment_status', 'paid')
            ->whereHas('items', static fn ($q) => $q->where('product_id', $product->id))
            ->latest('id')
            ->first();

        $existing = Review::query()
            ->where('product_id', $product->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->update([
                'order_id' => $paidOrder?->id ?? $existing->order_id,
                'rating' => (int) $validated['rating'],
                'title' => trim($validated['title']),
                'body' => trim($validated['body']),
                'is_verified_purchase' => $paidOrder !== null || $existing->is_verified_purchase,
                'status' => 'approved',
            ]);
            $review = $existing->fresh('user:id,name');
        } else {
            $review = Review::query()->create([
                'product_id' => $product->id,
                'user_id' => $user->id,
                'order_id' => $paidOrder?->id,
                'rating' => (int) $validated['rating'],
                'title' => trim($validated['title']),
                'body' => trim($validated['body']),
                'is_verified_purchase' => $paidOrder !== null,
                'status' => 'approved',
            ])->load('user:id,name');
        }

        return $this->success(
            data: $this->formatReview($review),
            message: 'Thank you — your review has been published.',
            status: 201
        );
    }

    private function findActiveProduct(string $identifier): Product
    {
        $query = Product::query()->where('status', 'active');

        if (ctype_digit($identifier)) {
            $query->where('id', (int) $identifier);
        } else {
            $query->where('slug', $identifier);
        }

        return $query->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatReview(Review $review): array
    {
        return [
            'id' => $review->id,
            'author_name' => $review->user?->name ?? 'Verified Rider',
            'rating' => (int) $review->rating,
            'title' => $review->title,
            'body' => $review->body,
            'is_verified_purchase' => (bool) $review->is_verified_purchase,
            'created_at' => $review->created_at?->toIso8601String(),
        ];
    }
}
