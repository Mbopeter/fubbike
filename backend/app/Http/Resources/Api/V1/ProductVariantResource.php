<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serializes a buyable product variant with computed stock availability and resolved DB price.
 */
class ProductVariantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $inventory = $this->whenLoaded('inventory');
        $product = $this->relationLoaded('product') ? $this->product : null;

        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'sku' => $this->sku,
            'name' => $this->name,
            'attributes' => $this->attributes ?? [],
            'weight_kg' => $this->weight_kg !== null ? (string) $this->weight_kg : null,
            'is_default' => (bool) $this->is_default,
            'is_active' => (bool) $this->is_active,
            'price' => $product ? $product->resolveActivePrice($this->resource) : null,
            'inventory' => $inventory ? [
                'quantity_on_hand' => $inventory->quantity_on_hand,
                'quantity_reserved' => $inventory->quantity_reserved,
                'available_quantity' => $inventory->availableQuantity(),
                'availability_status' => $inventory->availabilityStatus(),
                'allow_preorder' => (bool) $inventory->allow_preorder,
                'preorder_eta' => $inventory->preorder_eta?->toDateString(),
                'warehouse_location' => $inventory->warehouse_location,
            ] : null,
        ];
    }
}
