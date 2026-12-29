<?php

namespace App\Http\Requests\Api\V1\Commerce;

use App\Http\Requests\Api\V1\BaseApiRequest;

/**
 * Validates server-side checkout quote calculations.
 */
class CalculateCheckoutRequest extends BaseApiRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'shipping_method_id' => ['required', 'integer', 'exists:shipping_methods,id'],
        ];
    }
}
