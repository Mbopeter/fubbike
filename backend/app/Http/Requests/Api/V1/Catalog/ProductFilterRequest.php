<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Http\Requests\Api\V1\BaseApiRequest;

/**
 * Validates and sanitizes public and admin catalog search, filter, sort, and pagination parameters.
 * Whitelists sort keys to prevent SQL injection through dynamic ORDER BY clauses.
 */
class ProductFilterRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('q'))) {
            $this->merge(['q' => trim($this->input('q'))]);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'category' => ['nullable', 'string', 'max:140'],
            'brand' => ['nullable', 'string', 'max:300'],
            'product_type' => ['nullable', 'in:vehicle,spare_part,gear,gift_card'],
            'condition' => ['nullable', 'in:new,warehouse_deal,refurbished'],
            'status' => ['nullable', 'in:draft,active,archived'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'in_stock' => ['nullable', 'boolean'],
            'on_sale' => ['nullable', 'boolean'],
            'featured' => ['nullable', 'boolean'],
            'best_seller' => ['nullable', 'boolean'],
            'compatible_with' => ['nullable', 'string', 'max:200'],
            'q' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', 'in:newest,price_asc,price_desc,name_asc,name_desc,best_selling'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
