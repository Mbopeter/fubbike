<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Commerce\AddToCartRequest;
use App\Http\Requests\Api\V1\Commerce\ApplyCouponRequest;
use App\Http\Requests\Api\V1\Commerce\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Services\Commerce\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Manages persistent guest and authenticated shopping carts (`/api/v1/cart/*`).
 */
class CartController extends ApiController
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $resolved = $this->cartService->resolveCart($request, createIfMissing: false);

        return $this->respondWithCart(
            data: $this->cartService->presentCart($resolved['cart']),
            message: 'Shopping cart retrieved.',
            guestToken: $resolved['guest_token'],
            attachCookie: $resolved['created_guest_token']
        );
    }

    public function addItem(AddToCartRequest $request): JsonResponse
    {
        $resolved = $this->cartService->resolveCart($request, createIfMissing: true);
        $cart = $this->cartService->addItem(
            cart: $resolved['cart'],
            variantId: (int) $request->validated('product_variant_id'),
            quantity: (int) $request->validated('quantity')
        );

        return $this->respondWithCart(
            data: $this->cartService->presentCart($cart),
            message: 'Item added to cart.',
            guestToken: $resolved['guest_token'],
            attachCookie: $resolved['created_guest_token']
        );
    }

    public function updateItem(UpdateCartItemRequest $request, CartItem $item): JsonResponse
    {
        $resolved = $this->cartService->resolveCart($request, createIfMissing: true);
        $cart = $this->cartService->updateItemQuantity(
            cart: $resolved['cart'],
            item: $item,
            quantity: (int) $request->validated('quantity')
        );

        return $this->respondWithCart(
            data: $this->cartService->presentCart($cart),
            message: 'Cart item updated.',
            guestToken: $resolved['guest_token'],
            attachCookie: $resolved['created_guest_token']
        );
    }

    public function removeItem(Request $request, CartItem $item): JsonResponse
    {
        $resolved = $this->cartService->resolveCart($request, createIfMissing: true);
        $cart = $this->cartService->removeItem($resolved['cart'], $item);

        return $this->respondWithCart(
            data: $this->cartService->presentCart($cart),
            message: 'Item removed from cart.',
            guestToken: $resolved['guest_token'],
            attachCookie: $resolved['created_guest_token']
        );
    }

    public function applyCoupon(ApplyCouponRequest $request): JsonResponse
    {
        $resolved = $this->cartService->resolveCart($request, createIfMissing: true);
        $cart = $this->cartService->applyCoupon($resolved['cart'], $request->validated('code'));

        return $this->respondWithCart(
            data: $this->cartService->presentCart($cart),
            message: 'Coupon applied.',
            guestToken: $resolved['guest_token'],
            attachCookie: $resolved['created_guest_token']
        );
    }

    public function removeCoupon(Request $request): JsonResponse
    {
        $resolved = $this->cartService->resolveCart($request, createIfMissing: true);
        $cart = $this->cartService->removeCoupon($resolved['cart']);

        return $this->respondWithCart(
            data: $this->cartService->presentCart($cart),
            message: 'Coupon removed.',
            guestToken: $resolved['guest_token'],
            attachCookie: $resolved['created_guest_token']
        );
    }

    /**
     * Merges a guest cart into the newly authenticated customer's persistent cart.
     */
    public function merge(Request $request): JsonResponse
    {
        $guestToken = $this->cartService->extractGuestToken($request);
        $cart = $this->cartService->mergeGuestCart($request->user(), $guestToken);

        return $this->success(
            data: $this->cartService->presentCart($cart),
            message: 'Carts merged successfully.'
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function respondWithCart(
        array $data,
        string $message,
        ?string $guestToken,
        bool $attachCookie
    ): JsonResponse {
        $meta = $guestToken ? ['cart_token' => $guestToken] : null;
        $response = $this->success(data: $data, message: $message, meta: $meta);

        if ($attachCookie && $guestToken) {
            $response->withCookie(
                cookie(
                    CartService::GUEST_COOKIE_NAME,
                    $guestToken,
                    60 * 24 * 14,
                    '/',
                    null,
                    app()->isProduction(),
                    true,
                    false,
                    'lax'
                )
            );
        }

        return $response;
    }
}
