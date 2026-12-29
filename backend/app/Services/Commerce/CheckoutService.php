<?php

namespace App\Services\Commerce;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Handles server-side checkout quotes and ACID transactional order placement.
 * Enforces row-level stock locking (`lockForUpdate`), idempotency keys to stop
 * duplicate orders, immutable line-item/address snapshots, and zero client price trust.
 */
class CheckoutService
{
    public function __construct(
        private readonly PricingCalculatorService $pricingCalculator,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Computes an authoritative server-side checkout quote for review before order submission.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function calculateQuote(Cart $cart, int $shippingMethodId): array
    {
        $method = ShippingMethod::query()
            ->where('id', $shippingMethodId)
            ->where('is_active', true)
            ->first();

        if (! $method) {
            throw ValidationException::withMessages(['shipping_method_id' => ['Selected shipping method is unavailable.']]);
        }

        $calc = $this->pricingCalculator->calculate($cart, $method);

        if ($calc['lines'] === []) {
            throw ValidationException::withMessages(['cart' => ['Your shopping cart is empty.']]);
        }

        if ($calc['has_unavailable_items']) {
            throw ValidationException::withMessages([
                'cart' => ['One or more items in your cart are unavailable or exceed stock. Please adjust your cart before checkout.'],
            ]);
        }

        // Prevent shipping full vehicles via lightweight small parcel courier.
        if ($calc['contains_vehicle'] && $method->carrier_type === 'parcel') {
            throw ValidationException::withMessages([
                'shipping_method_id' => ['Orders containing vehicles require Palletized Vehicle Delivery or Showroom Collection.'],
            ]);
        }

        return [
            'shipping_method' => [
                'id' => $method->id,
                'name' => $method->name,
                'code' => $method->code,
                'carrier_type' => $method->carrier_type,
                'requires_signature' => (bool) $method->requires_signature,
            ],
            'subtotal' => $calc['subtotal'],
            'discount_total' => $calc['discount_total'],
            'shipping_total' => $calc['shipping_total'],
            'tax_total' => $calc['tax_total'],
            'grand_total' => $calc['grand_total'],
            'items' => $calc['lines'],
        ];
    }

    /**
     * Places an order atomically inside a database transaction with row locking
     * and idempotency-key deduplication.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws ValidationException
     */
    public function placeOrder(Cart $cart, array $payload, ?User $actor, Request $request): Order
    {
        $idempotencyKey = ! empty($payload['idempotency_key']) ? trim((string) $payload['idempotency_key']) : null;

        // Idempotency guard: return existing order cleanly if the same key was already processed.
        if ($idempotencyKey !== null) {
            $existing = Order::query()
                ->where('idempotency_key', $idempotencyKey)
                ->with(['items', 'shippingMethod', 'coupon'])
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        if (! $cart->exists || $cart->items()->count() === 0) {
            throw ValidationException::withMessages(['cart' => ['Cannot place an order with an empty cart.']]);
        }

        $method = ShippingMethod::query()
            ->where('id', (int) $payload['shipping_method_id'])
            ->where('is_active', true)
            ->first();

        if (! $method) {
            throw ValidationException::withMessages(['shipping_method_id' => ['Selected shipping method is unavailable.']]);
        }

        return DB::transaction(function () use ($cart, $method, $payload, $idempotencyKey, $actor, $request): Order {
            // Re-check idempotency inside the transaction boundary.
            if ($idempotencyKey !== null) {
                $existingInsideTx = Order::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingInsideTx) {
                    return $existingInsideTx->load(['items', 'shippingMethod', 'coupon']);
                }
            }

            $cart->refresh();
            $cart->load(['coupon', 'items.variant.product.prices', 'items.variant.inventory']);

            if ($cart->items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => ['Cannot place an order with an empty cart.']]);
            }

            // Lock inventory rows for every cart item to prevent concurrent overselling.
            foreach ($cart->items as $cartItem) {
                /** @var ProductVariant|null $variant */
                $variant = $cartItem->variant;
                if (! $variant || ! $variant->is_active || ! $variant->product || $variant->product->status !== 'active') {
                    throw ValidationException::withMessages([
                        'cart' => ['One or more cart items are no longer active.'],
                    ]);
                }

                $inventory = Inventory::query()
                    ->where('product_variant_id', $variant->id)
                    ->lockForUpdate()
                    ->first();

                $available = $inventory ? $inventory->availableQuantity() : 0;
                $allowPreorder = $inventory ? (bool) $inventory->allow_preorder : false;

                if (! $allowPreorder && $available < $cartItem->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => ["Insufficient stock for {$variant->product->name} ({$variant->name}). Available: {$available}."],
                    ]);
                }
            }

            $calc = $this->pricingCalculator->calculate($cart, $method);

            if ($calc['contains_vehicle'] && $method->carrier_type === 'parcel') {
                throw ValidationException::withMessages([
                    'shipping_method_id' => ['Orders containing vehicles require Palletized Vehicle Delivery or Showroom Collection.'],
                ]);
            }

            $shippingAddress = $payload['shipping_address'];
            $billingAddress = $payload['billing_address'] ?? $shippingAddress;

            // Validate and consume coupon atomically if attached
            $couponId = null;
            if ($cart->coupon_id && $calc['discount_pence'] > 0) {
                $coupon = Coupon::query()->where('id', $cart->coupon_id)->lockForUpdate()->first();
                if ($coupon && $coupon->is_active && ($coupon->max_uses === null || $coupon->used_count < $coupon->max_uses)) {
                    $coupon->increment('used_count');
                    $couponId = $coupon->id;
                }
            }

            $order = Order::query()->create([
                'order_number' => $this->generateOrderNumber(),
                'idempotency_key' => $idempotencyKey,
                'user_id' => $actor?->id,
                'customer_email' => $payload['customer_email'],
                'status' => 'pending_payment',
                'payment_status' => 'unpaid',
                'shipping_method_id' => $method->id,
                'coupon_id' => $couponId,
                'shipping_address_snapshot' => $shippingAddress,
                'billing_address_snapshot' => $billingAddress,
                'subtotal' => $calc['subtotal'],
                'discount_total' => $calc['discount_total'],
                'shipping_total' => $calc['shipping_total'],
                'tax_total' => $calc['tax_total'],
                'grand_total' => $calc['grand_total'],
                'customer_notes' => $payload['customer_notes'] ?? null,
                'placed_at' => now(),
            ]);

            // Create immutable order item snapshots and reserve stock
            foreach ($calc['lines'] as $line) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $line['product_id'],
                    'product_variant_id' => $line['product_variant_id'],
                    'product_name' => $line['product_name'],
                    'variant_name' => $line['variant_name'],
                    'sku' => $line['sku'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_amount' => '0.00',
                    'line_total' => $line['line_total'],
                ]);

                $inventory = Inventory::query()
                    ->where('product_variant_id', $line['product_variant_id'])
                    ->lockForUpdate()
                    ->first();

                if ($inventory) {
                    $inventory->increment('quantity_reserved', $line['quantity']);

                    StockMovement::query()->create([
                        'product_variant_id' => $line['product_variant_id'],
                        'user_id' => $actor?->id,
                        'movement_type' => 'reservation',
                        'quantity_change' => -$line['quantity'],
                        'balance_after' => $inventory->fresh()->availableQuantity(),
                        'reference_type' => Order::class,
                        'reference_id' => $order->id,
                        'notes' => "Reserved for order {$order->order_number}.",
                    ]);
                }
            }

            // Clear cart items & detached coupon after successful order creation
            $cart->items()->delete();
            $cart->update(['coupon_id' => null]);

            $this->auditLogService->record(
                action: 'order.placed',
                auditableType: Order::class,
                auditableId: $order->id,
                actor: $actor,
                newValues: [
                    'order_number' => $order->order_number,
                    'grand_total' => $order->grand_total,
                    'shipping_method' => $method->code,
                ],
                request: $request
            );

            return $order->load(['items', 'shippingMethod', 'coupon']);
        });
    }

    private function generateOrderNumber(): string
    {
        do {
            $candidate = 'AT-'.now()->format('Y').'-'.strtoupper(Str::random(6));
        } while (Order::withTrashed()->where('order_number', $candidate)->exists());

        return $candidate;
    }
}
