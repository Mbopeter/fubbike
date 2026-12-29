<?php

namespace App\Http\Requests\Api\V1\Commerce;

use App\Http\Requests\Api\V1\BaseApiRequest;

/**
 * Validates order checkout payloads.
 * Note: Any client-submitted monetary fields (prices, totals, discounts) are never
 * validated or consumed; totals are always recomputed on the server.
 */
class PlaceOrderRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('customer_email'))) {
            $this->merge(['customer_email' => mb_strtolower(trim($this->input('customer_email')))]);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'customer_email' => ['required', 'string', 'email:rfc', 'max:160'],
            'shipping_method_id' => ['required', 'integer', 'exists:shipping_methods,id'],
            'customer_notes' => ['nullable', 'string', 'max:500'],
            'accept_terms' => ['required', 'accepted'],

            'shipping_address' => ['required', 'array'],
            'shipping_address.recipient_name' => ['required', 'string', 'min:2', 'max:120'],
            'shipping_address.phone' => ['required', 'string', 'min:6', 'max:30'],
            'shipping_address.address_line_1' => ['required', 'string', 'min:3', 'max:180'],
            'shipping_address.address_line_2' => ['nullable', 'string', 'max:180'],
            'shipping_address.city' => ['required', 'string', 'min:2', 'max:100'],
            'shipping_address.county' => ['nullable', 'string', 'max:100'],
            'shipping_address.postal_code' => ['required', 'string', 'min:3', 'max:20'],
            'shipping_address.country_code' => ['required', 'string', 'size:2'],

            'billing_address' => ['nullable', 'array'],
            'billing_address.recipient_name' => ['required_with:billing_address', 'string', 'max:120'],
            'billing_address.phone' => ['required_with:billing_address', 'string', 'max:30'],
            'billing_address.address_line_1' => ['required_with:billing_address', 'string', 'max:180'],
            'billing_address.address_line_2' => ['nullable', 'string', 'max:180'],
            'billing_address.city' => ['required_with:billing_address', 'string', 'max:100'],
            'billing_address.county' => ['nullable', 'string', 'max:100'],
            'billing_address.postal_code' => ['required_with:billing_address', 'string', 'max:20'],
            'billing_address.country_code' => ['required_with:billing_address', 'string', 'size:2'],
        ];
    }
}
