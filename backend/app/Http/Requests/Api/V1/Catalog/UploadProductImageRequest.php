<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Http\Requests\Api\V1\BaseApiRequest;
use Illuminate\Validation\Validator;

/**
 * Validates product image uploads securely using real image MIME verification,
 * binary `getimagesize()` header checks, and strict file size caps (5MB max).
 */
class UploadProductImageRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge($this->trimStringValues($this->only(['alt_text'])));
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'alt_text' => ['nullable', 'string', 'max:180'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_primary' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $file = $this->file('image');
            if ($file && $file->isValid()) {
                $info = @getimagesize($file->getRealPath());
                if ($info === false) {
                    $validator->errors()->add('image', 'Uploaded file is not a valid binary image.');
                }
            }
        });
    }
}
