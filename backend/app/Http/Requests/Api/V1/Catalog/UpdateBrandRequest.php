<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Http\Requests\Api\V1\BaseApiRequest;
use Illuminate\Validation\Rule;

/**
 * Validates brand updates.
 */
class UpdateBrandRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge($this->trimStringValues($this->only(['name', 'slug', 'logo_path', 'description'])));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $brandId = $this->route('brand')?->id ?? $this->route('brand');

        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:120'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:140', Rule::unique('brands', 'slug')->ignore($brandId)],
            'logo_path' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
