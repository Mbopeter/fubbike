<?php

namespace App\Http\Requests\Api\V1\Commerce;

use App\Http\Requests\Api\V1\BaseApiRequest;

/**
 * Validates updating a cart line quantity (minimum 1, maximum 50).
 */
class UpdateCartItemRequest extends BaseApiRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }
}
