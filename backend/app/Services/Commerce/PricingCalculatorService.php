<?php

namespace App\Services\Commerce;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\ShippingMethod;

/**
 * Performs authoritative server-side pricing, coupon, shipping, and UK VAT
 * calculations in exact integer pence to prevent floating-point drift and
 * client-side price tampering.
 */
class PricingCalculatorService
{
    private const DEFAULT_VAT_RATE_PERCENT = 20;

    /**
     * Calculates complete cart and optional shipping breakdown from database records.
     *
     * @return array{
     *   subtotal_pence: int,
     *   discount_pence: int,
     *   shipping_pence: int,
     *   tax_pence: int,
     *   grand_total_pence: int,
     *   subtotal: string,
     *   discount_total: string,
     *   shipping_total: string,
     *   tax_total: string,
     *   grand_total: string,
     *   has_unavailable_items: bool,
     *   contains_vehicle: bool,
     *   lines: list<array<string, mixed>>
     * }
     */
    public function calculate(Cart $cart, ?ShippingMethod $shippingMethod = null): array
    {
        $cart->loadMissing([
            'coupon',
            'items.variant.inventory',
            'items.variant.product.prices',
            'items.variant.product.images',
        ]);

        $subtotalPence = 0;
        $hasUnavailable = false;
        $containsVehicle = false;
        $lines = [];

        /** @var CartItem $item */
        foreach ($cart->items as $item) {
            $variant = $item->variant;
            $product = $variant?->product;

            $isAvailable = true;
            $unavailableReason = null;

            if (! $variant || ! $variant->is_active || ! $product || $product->status !== 'active') {
                $isAvailable = false;
                $unavailableReason = 'Product option is no longer available.';
            } else {
                if ($product->product_type === 'vehicle') {
                    $containsVehicle = true;
                }

                $inventory = $variant->inventory;
                $availableQty = $inventory ? $inventory->availableQuantity() : 0;
                $allowPreorder = $inventory ? (bool) $inventory->allow_preorder : false;

                if (! $allowPreorder && $availableQty <= 0) {
                    $isAvailable = false;
                    $unavailableReason = 'Currently out of stock.';
                } elseif (! $allowPreorder && $item->quantity > $availableQty) {
                    $isAvailable = false;
                    $unavailableReason = "Only {$availableQty} unit(s) available in stock.";
                }
            }

            if (! $isAvailable) {
                $hasUnavailable = true;
            }

            $priceData = $product?->resolveActivePrice($variant);
            $unitPrice = $priceData['effective_price'] ?? '0.00';
            $unitPence = $this->toPence($unitPrice);
            $lineTotalPence = $unitPence * $item->quantity;

            if ($isAvailable) {
                $subtotalPence += $lineTotalPence;
            }

            $lines[] = [
                'cart_item_id' => $item->id,
                'product_id' => $product?->id,
                'product_variant_id' => $item->product_variant_id,
                'product_name' => $product?->name ?? 'Unavailable Product',
                'product_slug' => $product?->slug,
                'product_type' => $product?->product_type,
                'variant_name' => $variant?->name ?? 'Standard',
                'sku' => $variant?->sku ?? ($product?->sku ?? ''),
                'quantity' => $item->quantity,
                'unit_price' => $this->fromPence($unitPence),
                'unit_price_pence' => $unitPence,
                'line_total' => $this->fromPence($lineTotalPence),
                'line_total_pence' => $lineTotalPence,
                'available_quantity' => $variant?->inventory?->availableQuantity() ?? 0,
                'allow_preorder' => (bool) ($variant?->inventory?->allow_preorder ?? false),
                'is_available' => $isAvailable,
                'unavailable_reason' => $unavailableReason,
            ];
        }

        // Coupon calculation strictly against valid available subtotal
        $discountPence = $this->calculateCouponDiscountPence($cart->coupon, $subtotalPence);
        $discountedSubtotalPence = max(0, $subtotalPence - $discountPence);

        // Shipping calculation based on ShippingMethod rules & free threshold
        $shippingPence = 0;
        if ($shippingMethod) {
            $baseRatePence = $this->toPence((string) $shippingMethod->base_rate);
            $thresholdPence = $shippingMethod->free_threshold !== null
                ? $this->toPence((string) $shippingMethod->free_threshold)
                : null;

            if ($thresholdPence !== null && $discountedSubtotalPence >= $thresholdPence) {
                $shippingPence = 0;
            } else {
                $shippingPence = $baseRatePence;
            }
        }

        $grandTotalPence = $discountedSubtotalPence + $shippingPence;

        // Extract VAT component from VAT-inclusive UK retail totals.
        $taxPence = (int) round(($grandTotalPence * self::DEFAULT_VAT_RATE_PERCENT) / (100 + self::DEFAULT_VAT_RATE_PERCENT));

        return [
            'subtotal_pence' => $subtotalPence,
            'discount_pence' => $discountPence,
            'shipping_pence' => $shippingPence,
            'tax_pence' => $taxPence,
            'grand_total_pence' => $grandTotalPence,
            'subtotal' => $this->fromPence($subtotalPence),
            'discount_total' => $this->fromPence($discountPence),
            'shipping_total' => $this->fromPence($shippingPence),
            'tax_total' => $this->fromPence($taxPence),
            'grand_total' => $this->fromPence($grandTotalPence),
            'has_unavailable_items' => $hasUnavailable,
            'contains_vehicle' => $containsVehicle,
            'lines' => $lines,
        ];
    }

    public function calculateCouponDiscountPence(?Coupon $coupon, int $subtotalPence): int
    {
        if (! $coupon || ! $coupon->is_active || $subtotalPence <= 0) {
            return 0;
        }

        $now = now();
        if (($coupon->starts_at && $coupon->starts_at->isAfter($now))
            || ($coupon->ends_at && $coupon->ends_at->isBefore($now))) {
            return 0;
        }

        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            return 0;
        }

        $minOrderPence = $this->toPence((string) $coupon->min_order_amount);
        if ($subtotalPence < $minOrderPence) {
            return 0;
        }

        if ($coupon->type === 'percentage') {
            $percent = min(100.0, max(0.0, (float) $coupon->value));

            return (int) min($subtotalPence, round(($subtotalPence * $percent) / 100));
        }

        $fixedPence = $this->toPence((string) $coupon->value);

        return min($subtotalPence, $fixedPence);
    }

    public function toPence(string $decimalAmount): int
    {
        return (int) round(((float) $decimalAmount) * 100);
    }

    public function fromPence(int $pence): string
    {
        return number_format($pence / 100, 2, '.', '');
    }
}
