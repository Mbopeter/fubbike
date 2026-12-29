<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Http\Requests\Api\V1\BaseApiRequest;
use Illuminate\Validation\Rule;

/**
 * Validates updates to an existing product variant.
 */
class UpdateVariantRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge($this->trimStringValues($this->only(['sku', 'name'])));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $variantId = $this->route('variant')?->id ?? $this->route('variant');

        return [
            'sku' => ['sometimes', 'required', 'string', 'max:80', Rule::unique('product_variants', 'sku')->ignore($variantId)],
            'name' => ['sometimes', 'required', 'string', 'max:140'],
            'attributes' => ['nullable', 'array'],
            'weight_kg' => ['nullable', 'numeric', 'min:0'],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
