<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serializes authoritative order details, immutable address snapshots,
 * line items, payment gateway states, shipments, and DECIMAL monetary totals.
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'customer_email' => $this->customer_email,
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'subtotal' => (string) $this->subtotal,
            'discount_total' => (string) $this->discount_total,
            'shipping_total' => (string) $this->shipping_total,
            'tax_total' => (string) $this->tax_total,
            'grand_total' => (string) $this->grand_total,
            'customer_notes' => $this->customer_notes,
            'cancellation_reason' => $this->cancellation_reason,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'shipping_address' => $this->shipping_address_snapshot,
            'billing_address' => $this->billing_address_snapshot,
            'shipping_method' => $this->whenLoaded('shippingMethod', fn () => $this->shippingMethod ? [
                'id' => $this->shippingMethod->id,
                'name' => $this->shippingMethod->name,
                'code' => $this->shippingMethod->code,
                'carrier_type' => $this->shippingMethod->carrier_type,
                'requires_signature' => (bool) $this->shippingMethod->requires_signature,
            ] : null),
            'coupon' => $this->whenLoaded('coupon', fn () => $this->coupon ? [
                'code' => $this->coupon->code,
                'type' => $this->coupon->type,
                'value' => (string) $this->coupon->value,
            ] : null),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(static fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_variant_id' => $item->product_variant_id,
                'product_name' => $item->product_name,
                'variant_name' => $item->variant_name,
                'sku' => $item->sku,
                'quantity' => $item->quantity,
                'unit_price' => (string) $item->unit_price,
                'line_total' => (string) $item->line_total,
            ])),
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(static fn ($payment) => [
                'id' => $payment->id,
                'provider' => $payment->provider,
                'provider_payment_id' => $payment->provider_payment_id,
                'amount' => (string) $payment->amount,
                'refunded_amount' => (string) $payment->refunded_amount,
                'currency' => $payment->currency,
                'status' => $payment->status,
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'transactions' => $payment->relationLoaded('transactions')
                    ? $payment->transactions->map(static fn ($tx) => [
                        'id' => $tx->id,
                        'event_type' => $tx->event_type,
                        'provider_event_id' => $tx->provider_event_id,
                        'amount' => (string) $tx->amount,
                        'status' => $tx->status,
                        'created_at' => $tx->created_at?->toIso8601String(),
                    ])
                    : null,
            ])),
            'shipments' => $this->whenLoaded('shipments', fn () => $this->shipments->map(static fn ($shipment) => [
                'id' => $shipment->id,
                'carrier_name' => $shipment->carrier_name,
                'tracking_number' => $shipment->tracking_number,
                'tracking_url' => $shipment->tracking_url,
                'status' => $shipment->status,
                'dispatched_at' => $shipment->dispatched_at?->toIso8601String(),
                'delivered_at' => $shipment->delivered_at?->toIso8601String(),
            ])),
            'placed_at' => $this->placed_at?->toIso8601String(),
        ];
    }
}
