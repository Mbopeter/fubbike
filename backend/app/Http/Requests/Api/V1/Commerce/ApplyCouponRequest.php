<?php

namespace App\Http\Requests\Api\V1\Commerce;

use App\Http\Requests\Api\V1\BaseApiRequest;

/**
 * Validates promotional coupon code submissions.
 */
class ApplyCouponRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'min:2', 'max:60'],
        ];
    }
}
