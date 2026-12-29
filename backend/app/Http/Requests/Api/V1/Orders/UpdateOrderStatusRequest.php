<?php

namespace App\Http\Requests\Api\V1\Orders;

use App\Http\Requests\Api\V1\BaseApiRequest;

class UpdateOrderStatusRequest extends BaseApiRequest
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
            'status' => ['required', 'string', 'in:processing,dispatched,delivered,cancelled'],
            'carrier_name' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
            'tracking_url' => ['nullable', 'url', 'max:255'],
            'cancellation_reason' => ['nullable', 'string', 'max:400'],
        ];
    }
}
