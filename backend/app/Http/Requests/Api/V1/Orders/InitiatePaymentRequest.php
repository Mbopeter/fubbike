<?php

namespace App\Http\Requests\Api\V1\Orders;

use App\Http\Requests\Api\V1\BaseApiRequest;

/**
 * Validates payment initiation requests and rejects any attempt to send raw card/CVV data.
 */
class InitiatePaymentRequest extends BaseApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['nullable', 'email', 'max:255'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'card_number' => ['prohibited'],
            'pan' => ['prohibited'],
            'cvv' => ['prohibited'],
            'cvc' => ['prohibited'],
            'expiry' => ['prohibited'],
            'card_expiry' => ['prohibited'],
            'card' => ['prohibited'],
            'amount' => ['prohibited'],
        ];
    }
}
