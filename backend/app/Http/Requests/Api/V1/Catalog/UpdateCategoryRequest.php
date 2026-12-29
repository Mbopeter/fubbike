<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Http\Requests\Api\V1\BaseApiRequest;
use Illuminate\Validation\Rule;

/**
 * Validates category updates including nested parent reassignment.
 */
class UpdateCategoryRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge($this->trimStringValues($this->only(['name', 'slug', 'description', 'image_path'])));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $categoryId = $this->route('category')?->id ?? $this->route('category');

        return [
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:120'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:140', Rule::unique('categories', 'slug')->ignore($categoryId)],
            'type' => ['sometimes', 'required', 'in:vehicle,spare_part,gear,general'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image_path' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'show_in_mega_menu' => ['sometimes', 'boolean'],
        ];
    }
}
