<?php

namespace App\Http\Requests\Api\V1\Commerce;

use App\Http\Requests\Api\V1\BaseApiRequest;

/**
 * Validates adding a buyable variant to the shopping cart.
 * Strictly forbids zero or negative quantities.
 */
class AddToCartRequest extends BaseApiRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }
}
