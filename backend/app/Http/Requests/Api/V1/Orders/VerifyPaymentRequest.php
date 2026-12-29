<?php

namespace App\Http\Requests\Api\V1\Orders;

use App\Http\Requests\Api\V1\BaseApiRequest;

/**
 * Validates server-side payment verification requests. Strictly rejects raw PAN/CVV
 * fields and client-submitted payment status or amount overrides.
 */
class VerifyPaymentRequest extends BaseApiRequest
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
            'provider_payment_id' => ['nullable', 'string', 'max:160'],
            'payment_method_token' => ['nullable', 'string', 'regex:/^pm_[a-zA-Z0-9_]+$/', 'max:120'],
            'card_number' => ['prohibited'],
            'pan' => ['prohibited'],
            'cvv' => ['prohibited'],
            'cvc' => ['prohibited'],
            'expiry' => ['prohibited'],
            'card_expiry' => ['prohibited'],
            'card' => ['prohibited'],
            'status' => ['prohibited'],
            'payment_status' => ['prohibited'],
            'paid' => ['prohibited'],
            'amount' => ['prohibited'],
        ];
    }
}
