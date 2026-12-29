<?php

namespace App\Services\Commerce;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Manages persistent guest & authenticated shopping carts, stock availability
 * validation on cart mutations, coupon application, and login cart merging.
 */
class CartService
{
    public const GUEST_COOKIE_NAME = 'apextrail_cart_token';

    public function __construct(
        private readonly PricingCalculatorService $pricingCalculator,
    ) {}

    /**
     * Resolves or creates the caller's persistent cart (by user_id or guest_token).
     *
     * @return array{cart: Cart, guest_token: string|null, created_guest_token: bool}
     */
    public function resolveCart(Request $request, bool $createIfMissing = true): array
    {
        $user = $request->user('sanctum') ?? $request->user();
        $incomingToken = $this->extractGuestToken($request);

        if ($user) {
            $cart = Cart::query()->where('user_id', $user->id)->first();
            if (! $cart && $createIfMissing) {
                $cart = Cart::query()->create([
                    'user_id' => $user->id,
                    'currency' => 'GBP',
                    'expires_at' => now()->addDays(30),
                ]);
            }

            return ['cart' => $cart ?? new Cart(['currency' => 'GBP']), 'guest_token' => null, 'created_guest_token' => false];
        }

        if ($incomingToken) {
            $cart = Cart::query()->where('guest_token', $incomingToken)->first();
            if ($cart) {
                return ['cart' => $cart, 'guest_token' => $incomingToken, 'created_guest_token' => false];
            }
        }

        $token = $incomingToken ?: Str::random(48);
        if (! $createIfMissing) {
            return ['cart' => new Cart(['currency' => 'GBP']), 'guest_token' => $token, 'created_guest_token' => false];
        }

        $cart = Cart::query()->create([
            'guest_token' => $token,
            'currency' => 'GBP',
            'expires_at' => now()->addDays(14),
        ]);

        return ['cart' => $cart, 'guest_token' => $token, 'created_guest_token' => true];
    }

    /**
     * Adds a variant to the cart after validating product status and stock availability.
     *
     * @throws ValidationException
     */
    public function addItem(Cart $cart, int $variantId, int $quantity): Cart
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => ['Quantity must be at least 1.']]);
        }

        $variant = ProductVariant::query()
            ->with(['product', 'inventory'])
            ->findOrFail($variantId);

        if (! $variant->is_active || ! $variant->product || $variant->product->status !== 'active') {
            throw ValidationException::withMessages(['product_variant_id' => ['This product option is currently unavailable.']]);
        }

        return DB::transaction(function () use ($cart, $variant, $quantity): Cart {
            $existing = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('product_variant_id', $variant->id)
                ->first();

            $targetQty = ($existing ? $existing->quantity : 0) + $quantity;
            $this->assertStockSupportsQuantity($variant, $targetQty);

            if ($existing) {
                $existing->update(['quantity' => $targetQty]);
            } else {
                CartItem::query()->create([
                    'cart_id' => $cart->id,
                    'product_variant_id' => $variant->id,
                    'quantity' => $targetQty,
                ]);
            }

            $cart->touch();

            return $cart->fresh();
        });
    }

    /**
     * Updates an existing cart item quantity after validating ownership and stock.
     *
     * @throws ValidationException
     */
    public function updateItemQuantity(Cart $cart, CartItem $item, int $quantity): Cart
    {
        if ($item->cart_id !== $cart->id) {
            throw ValidationException::withMessages(['item' => ['Cart item does not belong to your cart.']]);
        }

        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => ['Quantity must be at least 1.']]);
        }

        $variant = $item->variant()->with(['product', 'inventory'])->firstOrFail();
        $this->assertStockSupportsQuantity($variant, $quantity);

        $item->update(['quantity' => $quantity]);
        $cart->touch();

        return $cart->fresh();
    }

    /**
     * Removes a line item from the caller's cart.
     *
     * @throws ValidationException
     */
    public function removeItem(Cart $cart, CartItem $item): Cart
    {
        if ($item->cart_id !== $cart->id) {
            throw ValidationException::withMessages(['item' => ['Cart item does not belong to your cart.']]);
        }

        $item->delete();
        $cart->touch();

        return $cart->fresh();
    }

    /**
     * Validates and applies a coupon code to the cart.
     *
     * @throws ValidationException
     */
    public function applyCoupon(Cart $cart, string $code): Cart
    {
        $normalized = strtoupper(trim($code));
        $coupon = Coupon::query()->where('code', $normalized)->first();

        if (! $coupon || ! $coupon->is_active) {
            throw ValidationException::withMessages(['code' => ['Coupon code is invalid or inactive.']]);
        }

        $now = now();
        if (($coupon->starts_at && $coupon->starts_at->isAfter($now))
            || ($coupon->ends_at && $coupon->ends_at->isBefore($now))) {
            throw ValidationException::withMessages(['code' => ['This coupon has expired or is not active yet.']]);
        }

        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            throw ValidationException::withMessages(['code' => ['This coupon has reached its maximum redemptions.']]);
        }

        $totals = $this->pricingCalculator->calculate($cart);
        $minPence = $this->pricingCalculator->toPence((string) $coupon->min_order_amount);
        if ($totals['subtotal_pence'] < $minPence) {
            throw ValidationException::withMessages([
                'code' => ["Minimum order of £{$coupon->min_order_amount} required for this coupon."],
            ]);
        }

        $cart->update(['coupon_id' => $coupon->id]);

        return $cart->fresh();
    }

    public function removeCoupon(Cart $cart): Cart
    {
        $cart->update(['coupon_id' => null]);

        return $cart->fresh();
    }

    /**
     * Merges a guest cart into an authenticated user's cart upon login.
     */
    public function mergeGuestCart(User $user, ?string $guestToken): Cart
    {
        $userCart = Cart::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['currency' => 'GBP', 'expires_at' => now()->addDays(30)]
        );

        if (! $guestToken) {
            return $userCart;
        }

        $guestCart = Cart::query()->where('guest_token', $guestToken)->with('items.variant.inventory')->first();
        if (! $guestCart) {
            return $userCart;
        }

        DB::transaction(function () use ($userCart, $guestCart): void {
            foreach ($guestCart->items as $guestItem) {
                $variant = $guestItem->variant;
                if (! $variant || ! $variant->is_active) {
                    continue;
                }

                $existing = CartItem::query()
                    ->where('cart_id', $userCart->id)
                    ->where('product_variant_id', $guestItem->product_variant_id)
                    ->first();

                $combinedQty = ($existing ? $existing->quantity : 0) + $guestItem->quantity;
                $available = $variant->inventory?->availableQuantity() ?? 0;
                $allowPreorder = (bool) ($variant->inventory?->allow_preorder ?? false);
                $safeQty = $allowPreorder ? $combinedQty : min($combinedQty, max(0, $available));

                if ($safeQty <= 0) {
                    continue;
                }

                if ($existing) {
                    $existing->update(['quantity' => $safeQty]);
                } else {
                    CartItem::query()->create([
                        'cart_id' => $userCart->id,
                        'product_variant_id' => $guestItem->product_variant_id,
                        'quantity' => $safeQty,
                    ]);
                }
            }

            if (! $userCart->coupon_id && $guestCart->coupon_id) {
                $userCart->update(['coupon_id' => $guestCart->coupon_id]);
            }

            $guestCart->delete();
        });

        return $userCart->fresh();
    }

    /**
     * Formats the cart payload using server-authoritative pricing and live availability.
     *
     * @return array<string, mixed>
     */
    public function presentCart(Cart $cart): array
    {
        if (! $cart->exists) {
            return [
                'id' => null,
                'currency' => 'GBP',
                'item_count' => 0,
                'items' => [],
                'coupon' => null,
                'subtotal' => '0.00',
                'discount_total' => '0.00',
                'tax_total' => '0.00',
                'grand_total' => '0.00',
                'has_unavailable_items' => false,
                'contains_vehicle' => false,
            ];
        }

        $calc = $this->pricingCalculator->calculate($cart);
        $itemCount = array_sum(array_column($calc['lines'], 'quantity'));

        return [
            'id' => $cart->id,
            'currency' => $cart->currency ?? 'GBP',
            'item_count' => $itemCount,
            'items' => $calc['lines'],
            'coupon' => $cart->coupon ? [
                'code' => $cart->coupon->code,
                'type' => $cart->coupon->type,
                'value' => (string) $cart->coupon->value,
            ] : null,
            'subtotal' => $calc['subtotal'],
            'discount_total' => $calc['discount_total'],
            'tax_total' => $calc['tax_total'],
            'grand_total' => $calc['grand_total'],
            'has_unavailable_items' => $calc['has_unavailable_items'],
            'contains_vehicle' => $calc['contains_vehicle'],
        ];
    }

    public function extractGuestToken(Request $request): ?string
    {
        $headerToken = $request->header('X-Cart-Token');
        if (is_string($headerToken) && $headerToken !== '') {
            return trim($headerToken);
        }

        $cookieToken = $request->cookie(self::GUEST_COOKIE_NAME);

        return is_string($cookieToken) && $cookieToken !== '' ? trim($cookieToken) : null;
    }

    /**
     * @throws ValidationException
     */
    private function assertStockSupportsQuantity(ProductVariant $variant, int $quantity): void
    {
        $inventory = $variant->inventory;
        $available = $inventory ? $inventory->availableQuantity() : 0;
        $allowPreorder = $inventory ? (bool) $inventory->allow_preorder : false;

        if (! $allowPreorder && $available <= 0) {
            throw ValidationException::withMessages(['quantity' => ['This item is currently out of stock.']]);
        }

        if (! $allowPreorder && $quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => ["Only {$available} unit(s) currently available in stock."],
            ]);
        }
    }
}
