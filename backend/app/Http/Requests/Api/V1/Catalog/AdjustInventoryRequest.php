<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Http\Requests\Api\V1\BaseApiRequest;

/**
 * Validates manual inventory restocks, corrections, and returns.
 */
class AdjustInventoryRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge($this->trimStringValues($this->only(['notes', 'warehouse_location'])));
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'movement_type' => ['required', 'in:restock,adjustment,return'],
            'quantity_change' => ['required', 'integer', 'not_in:0'],
            'notes' => ['required', 'string', 'min:3', 'max:500'],
            'low_stock_threshold' => ['sometimes', 'integer', 'min:0'],
            'allow_preorder' => ['sometimes', 'boolean'],
            'preorder_eta' => ['nullable', 'date'],
            'warehouse_location' => ['nullable', 'string', 'max:80'],
        ];
    }
}
