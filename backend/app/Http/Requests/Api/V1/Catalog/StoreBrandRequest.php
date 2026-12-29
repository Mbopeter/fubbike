<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Http\Requests\Api\V1\BaseApiRequest;

/**
 * Validates creation of original/portfolio manufacturer brands.
 */
class StoreBrandRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge($this->trimStringValues($this->only(['name', 'slug', 'logo_path', 'description'])));
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'unique:brands,slug'],
            'logo_path' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
