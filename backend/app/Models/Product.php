<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Core catalog listing representing a complete vehicle, spare part, protective gear,
 * or digital gift card. Buyable SKUs and stock live in `ProductVariant` and `Inventory`.
 */
class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'slug',
        'sku',
        'product_type',
        'condition',
        'condition_notes',
        'short_description',
        'description',
        'specifications',
        'suitability_notes',
        'assembly_required',
        'is_featured',
        'is_best_seller',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'specifications' => 'array',
            'suitability_notes' => 'array',
            'assembly_required' => 'boolean',
            'is_featured' => 'boolean',
            'is_best_seller' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(Price::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function discounts(): BelongsToMany
    {
        return $this->belongsToMany(Discount::class, 'discount_product')->withTimestamps();
    }

    /**
     * Spare parts compatible with this vehicle product.
     */
    public function compatibleParts(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'product_compatibilities',
            'vehicle_product_id',
            'part_product_id'
        )->withPivot('fitment_notes')->withTimestamps();
    }

    /**
     * Vehicles that this spare part fits.
     */
    public function compatibleVehicles(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'product_compatibilities',
            'part_product_id',
            'vehicle_product_id'
        )->withPivot('fitment_notes')->withTimestamps();
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Resolves the authoritative active database price for a given variant (or product default).
     * Never accepts or trusts client-submitted pricing.
     *
     * @return array{currency: string, regular_price: string, sale_price: string|null, effective_price: string, discount_percent: int}|null
     */
    public function resolveActivePrice(?ProductVariant $variant = null): ?array
    {
        $now = now();
        $activePrices = $this->prices
            ->filter(static function (Price $price) use ($now): bool {
                if (! $price->is_active) {
                    return false;
                }
                if ($price->starts_at && $price->starts_at->isAfter($now)) {
                    return false;
                }
                if ($price->ends_at && $price->ends_at->isBefore($now)) {
                    return false;
                }

                return true;
            });

        $price = null;
        if ($variant) {
            $price = $activePrices->firstWhere('product_variant_id', $variant->id);
        }

        $price ??= $activePrices->firstWhere('product_variant_id', null) ?? $activePrices->first();

        if (! $price) {
            return null;
        }

        $regular = number_format((float) $price->regular_price, 2, '.', '');
        $sale = $price->sale_price !== null ? number_format((float) $price->sale_price, 2, '.', '') : null;

        $regularPence = (int) round(((float) $regular) * 100);
        $salePence = $sale !== null ? (int) round(((float) $sale) * 100) : null;
        $hasValidSale = $salePence !== null && $salePence < $regularPence;

        $effective = $hasValidSale ? $sale : $regular;
        $discountPercent = ($hasValidSale && $regularPence > 0)
            ? (int) round((($regularPence - $salePence) / $regularPence) * 100)
            : 0;

        return [
            'currency' => $price->currency,
            'regular_price' => $regular,
            'sale_price' => $sale,
            'effective_price' => $effective,
            'discount_percent' => $discountPercent,
        ];
    }
}
