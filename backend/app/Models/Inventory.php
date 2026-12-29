<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Authoritative stock counters for a single `ProductVariant`.
 */
class Inventory extends Model
{
    protected $table = 'inventory';

    protected $fillable = [
        'product_variant_id',
        'quantity_on_hand',
        'quantity_reserved',
        'low_stock_threshold',
        'allow_preorder',
        'preorder_eta',
        'warehouse_location',
    ];

    protected function casts(): array
    {
        return [
            'quantity_on_hand' => 'integer',
            'quantity_reserved' => 'integer',
            'low_stock_threshold' => 'integer',
            'allow_preorder' => 'boolean',
            'preorder_eta' => 'date',
        ];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * Computes sellable quantity excluding units reserved by pending orders.
     */
    public function availableQuantity(): int
    {
        return max(0, $this->quantity_on_hand - $this->quantity_reserved);
    }

    /**
     * Resolves a human- and frontend-consumable stock availability badge.
     */
    public function availabilityStatus(): string
    {
        $available = $this->availableQuantity();

        if ($available > $this->low_stock_threshold) {
            return 'in_stock';
        }

        if ($available > 0) {
            return 'low_stock';
        }

        return $this->allow_preorder ? 'preorder' : 'out_of_stock';
    }
}
