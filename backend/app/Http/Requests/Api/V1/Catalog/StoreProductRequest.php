<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Http\Requests\Api\V1\BaseApiRequest;

/**
 * Validates new product creation including specifications, suitability notes,
 * base pricing, and optional initial variants with initial stock.
 */
class StoreProductRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge($this->trimStringValues($this->only(['name', 'slug', 'sku', 'short_description', 'condition_notes'])));
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'name' => ['required', 'string', 'min:2', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200', 'unique:products,slug'],
            'sku' => ['required', 'string', 'max:80', 'unique:products,sku'],
            'product_type' => ['required', 'in:vehicle,spare_part,gear,gift_card'],
            'condition' => ['sometimes', 'in:new,warehouse_deal,refurbished'],
            'condition_notes' => ['nullable', 'string', 'max:500'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'specifications' => ['nullable', 'array'],
            'suitability_notes' => ['nullable', 'array'],
            'assembly_required' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_best_seller' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'in:draft,active,archived'],

            // Pricing rules for default product price
            'regular_price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lt:regular_price'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],

            // Optional initial variants (if omitted, a default variant is created automatically)
            'variants' => ['sometimes', 'array', 'min:1'],
            'variants.*.sku' => ['required', 'string', 'max:80', 'distinct', 'unique:product_variants,sku'],
            'variants.*.name' => ['required', 'string', 'max:140'],
            'variants.*.attributes' => ['nullable', 'array'],
            'variants.*.weight_kg' => ['nullable', 'numeric', 'min:0'],
            'variants.*.is_default' => ['sometimes', 'boolean'],
            'variants.*.initial_stock' => ['sometimes', 'integer', 'min:0'],

            'initial_stock' => ['sometimes', 'integer', 'min:0'],
            'warehouse_location' => ['nullable', 'string', 'max:80'],
        ];
    }
}
