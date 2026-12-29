<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base FormRequest for all `/api/v1/*` endpoints.
 * Validation errors automatically propagate through `ApiExceptionHandler`
 * as standardized 422 JSON envelopes.
 */
abstract class BaseApiRequest extends FormRequest
{
    /**
     * Subclasses override `authorize()` when route-specific permission checks apply.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitizes common string inputs by trimming leading/trailing whitespace.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected function trimStringValues(array $values): array
    {
        return array_map(
            static fn (mixed $value): mixed => is_string($value) ? trim($value) : $value,
            $values
        );
    }
}
