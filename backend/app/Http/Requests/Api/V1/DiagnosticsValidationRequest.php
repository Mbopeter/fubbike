<?php

namespace App\Http\Requests\Api\V1;

/**
 * Validates input payloads for the foundation diagnostics validation endpoint.
 * Used to verify FormRequest sanitization, rule enforcement, and 422 error structure
 * before domain modules are implemented.
 */
class DiagnosticsValidationRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge($this->trimStringValues($this->only(['service_name', 'contact_email', 'notes'])));
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'service_name' => ['required', 'string', 'min:2', 'max:80'],
            'contact_email' => ['required', 'string', 'email:rfc', 'max:160'],
            'notes' => ['nullable', 'string', 'max:250'],
        ];
    }
}
