<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Commerce\CalculateCheckoutRequest;
use App\Http\Requests\Api\V1\Commerce\PlaceOrderRequest;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\Order;
use App\Models\ShippingMethod;
use App\Services\Commerce\CartService;
use App\Services\Commerce\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Exposes delivery methods, authoritative server-side checkout quotes,
 * transactional order placement, and secure order confirmation lookup.
 */
class CheckoutController extends ApiController
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly CheckoutService $checkoutService,
    ) {}

    public function shippingMethods(): JsonResponse
    {
        $methods = ShippingMethod::query()
            ->where('is_active', true)
            ->orderBy('base_rate')
            ->get()
            ->map(static fn (ShippingMethod $method) => [
                'id' => $method->id,
                'name' => $method->name,
                'code' => $method->code,
                'description' => $method->description,
                'carrier_type' => $method->carrier_type,
                'base_rate' => (string) $method->base_rate,
                'free_threshold' => $method->free_threshold !== null ? (string) $method->free_threshold : null,
                'estimated_days_min' => $method->estimated_days_min,
                'estimated_days_max' => $method->estimated_days_max,
                'requires_signature' => (bool) $method->requires_signature,
            ]);

        return $this->success(
            data: $methods,
            message: 'Shipping methods retrieved.'
        );
    }

    public function calculate(CalculateCheckoutRequest $request): JsonResponse
    {
        $resolved = $this->cartService->resolveCart($request, createIfMissing: false);
        $quote = $this->checkoutService->calculateQuote(
            cart: $resolved['cart'],
            shippingMethodId: (int) $request->validated('shipping_method_id')
        );

        return $this->success(
            data: $quote,
            message: 'Checkout quote calculated.'
        );
    }

    public function store(PlaceOrderRequest $request): JsonResponse
    {
        $resolved = $this->cartService->resolveCart($request, createIfMissing: false);
        $user = $request->user('sanctum') ?? $request->user();
        $idempotencyKey = $request->validated('idempotency_key');

        $alreadyExisted = $idempotencyKey
            ? Order::query()->where('idempotency_key', $idempotencyKey)->exists()
            : false;

        $order = $this->checkoutService->placeOrder(
            cart: $resolved['cart'],
            payload: $request->validated(),
            actor: $user,
            request: $request
        );

        return $this->success(
            data: new OrderResource($order),
            message: $alreadyExisted ? 'Existing order returned for idempotency key.' : 'Order placed successfully.',
            status: $alreadyExisted ? 200 : 201
        );
    }

    /**
     * Retrieves an order confirmation safely for its authenticated owner or matching guest email.
     */
    public function showOrder(Request $request, string $orderNumber): JsonResponse
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with(['items', 'shippingMethod', 'coupon', 'payments', 'shipments'])
            ->firstOrFail();

        $user = $request->user('sanctum') ?? $request->user();
        $emailQuery = mb_strtolower(trim((string) $request->query('email', '')));

        $isOwner = $user && ($order->user_id === $user->id || $user->isAdmin());
        $matchesGuestEmail = $emailQuery !== '' && mb_strtolower($order->customer_email) === $emailQuery;

        if (! $isOwner && ! $matchesGuestEmail) {
            return $this->error(
                message: 'You are not authorized to view this order confirmation.',
                status: 403
            );
        }

        return $this->success(
            data: new OrderResource($order),
            message: 'Order confirmation retrieved.'
        );
    }
}
