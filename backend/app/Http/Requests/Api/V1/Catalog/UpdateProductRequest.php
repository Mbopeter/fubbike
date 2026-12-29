<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Http\Requests\Api\V1\BaseApiRequest;
use Illuminate\Validation\Rule;

/**
 * Validates updates to an existing catalog product.
 */
class UpdateProductRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge($this->trimStringValues($this->only(['name', 'slug', 'sku', 'short_description', 'condition_notes'])));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $productId = $this->route('product')?->id ?? $this->route('product');

        return [
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:180'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:200', Rule::unique('products', 'slug')->ignore($productId)],
            'sku' => ['sometimes', 'required', 'string', 'max:80', Rule::unique('products', 'sku')->ignore($productId)],
            'product_type' => ['sometimes', 'required', 'in:vehicle,spare_part,gear,gift_card'],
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
        ];
    }
}
