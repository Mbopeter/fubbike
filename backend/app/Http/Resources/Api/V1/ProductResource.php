<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serializes full catalog product details including authoritative DB pricing,
 * stock availability summary, specifications, suitability notes, and compatibilities.
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $defaultVariant = $this->relationLoaded('variants')
            ? ($this->variants->firstWhere('is_default', true) ?? $this->variants->first())
            : null;

        $totalAvailable = 0;
        $anyPreorder = false;
        if ($this->relationLoaded('variants')) {
            foreach ($this->variants as $variant) {
                if (! $variant->is_active || ! $variant->relationLoaded('inventory') || ! $variant->inventory) {
                    continue;
                }
                $totalAvailable += $variant->inventory->availableQuantity();
                if ($variant->inventory->allow_preorder) {
                    $anyPreorder = true;
                }
            }
        }

        $availabilityStatus = $totalAvailable > 3
            ? 'in_stock'
            : ($totalAvailable > 0 ? 'low_stock' : ($anyPreorder ? 'preorder' : 'out_of_stock'));

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'product_type' => $this->product_type,
            'condition' => $this->condition,
            'condition_notes' => $this->condition_notes,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'specifications' => $this->specifications ?? [],
            'suitability_notes' => $this->suitability_notes ?? [],
            'assembly_required' => (bool) $this->assembly_required,
            'is_featured' => (bool) $this->is_featured,
            'is_best_seller' => (bool) $this->is_best_seller,
            'status' => $this->status,
            'price' => $this->relationLoaded('prices')
                ? $this->resolveActivePrice($defaultVariant instanceof ProductVariant ? $defaultVariant : null)
                : null,
            'availability' => [
                'total_available_quantity' => $totalAvailable,
                'status' => $availabilityStatus,
            ],
            'category' => new CategoryResource($this->whenLoaded('category')),
            'category_ancestors' => $this->whenLoaded('category', function (): array {
                $ancestors = [];
                $cursor = $this->category;
                while ($cursor) {
                    array_unshift($ancestors, [
                        'id' => $cursor->id,
                        'name' => $cursor->name,
                        'slug' => $cursor->slug,
                        'type' => $cursor->type,
                    ]);
                    $cursor = $cursor->relationLoaded('parent') ? $cursor->parent : $cursor->parent()->first();
                }

                return $ancestors;
            }),
            'brand' => new BrandResource($this->whenLoaded('brand')),
            'images' => ProductImageResource::collection($this->whenLoaded('images')),
            'variants' => ProductVariantResource::collection($this->whenLoaded('variants')),
            'compatible_parts' => $this->whenLoaded('compatibleParts', fn () => $this->compatibleParts->map(static fn ($part) => [
                'id' => $part->id,
                'name' => $part->name,
                'slug' => $part->slug,
                'sku' => $part->sku,
                'fitment_notes' => $part->pivot?->fitment_notes,
            ])),
            'compatible_vehicles' => $this->whenLoaded('compatibleVehicles', fn () => $this->compatibleVehicles->map(static fn ($vehicle) => [
                'id' => $vehicle->id,
                'name' => $vehicle->name,
                'slug' => $vehicle->slug,
                'sku' => $vehicle->sku,
                'fitment_notes' => $vehicle->pivot?->fitment_notes,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
