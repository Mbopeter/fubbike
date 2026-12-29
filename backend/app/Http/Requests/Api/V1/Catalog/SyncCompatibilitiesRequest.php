<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Http\Requests\Api\V1\BaseApiRequest;

/**
 * Validates synchronizing compatible spare parts onto a vehicle product.
 */
class SyncCompatibilitiesRequest extends BaseApiRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'compatibilities' => ['present', 'array'],
            'compatibilities.*.part_product_id' => ['required', 'integer', 'exists:products,id', 'distinct'],
            'compatibilities.*.fitment_notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
