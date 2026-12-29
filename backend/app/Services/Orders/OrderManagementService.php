<?php

namespace App\Services\Orders;

use App\Models\Coupon;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Shipment;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\Commerce\PricingCalculatorService;
use App\Services\Payments\StripeGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Manages post-checkout order lifecycle workflows: customer/admin cancellation
 * with reservation release, fulfillment status transitions with shipment tracking,
 * and server-verified Stripe refunds with optional physical restocking.
 */
class OrderManagementService
{
    public function __construct(
        private readonly StripeGateway $gateway,
        private readonly PricingCalculatorService $pricingCalculator,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Cancels an unpaid order inside a transaction and releases reserved inventory.
     *
     * @throws ValidationException
     */
    public function cancelUnpaidOrder(
        Order $order,
        string $reason,
        ?User $actor = null,
        ?Request $request = null
    ): Order {
        return DB::transaction(function () use ($order, $reason, $actor, $request): Order {
            $lockedOrder = Order::query()
                ->where('id', $order->id)
                ->with('items')
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->payment_status === 'paid') {
                throw ValidationException::withMessages([
                    'order' => ['Paid orders cannot be cancelled without issuing a refund.'],
                ]);
            }

            if ($lockedOrder->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'order' => ['Order is already cancelled.'],
                ]);
            }

            if ($lockedOrder->status !== 'pending_payment') {
                throw ValidationException::withMessages([
                    'order' => ['Only pending-payment orders can be cancelled.'],
                ]);
            }

            foreach ($lockedOrder->items as $item) {
                $inventory = Inventory::query()
                    ->where('product_variant_id', $item->product_variant_id)
                    ->lockForUpdate()
                    ->first();

                if (! $inventory) {
                    continue;
                }

                $releaseQty = min($inventory->quantity_reserved, $item->quantity);
                if ($releaseQty > 0) {
                    $inventory->decrement('quantity_reserved', $releaseQty);

                    StockMovement::query()->create([
                        'product_variant_id' => $item->product_variant_id,
                        'user_id' => $actor?->id,
                        'movement_type' => 'release',
                        'quantity_change' => $releaseQty,
                        'balance_after' => $inventory->fresh()->availableQuantity(),
                        'reference_type' => Order::class,
                        'reference_id' => $lockedOrder->id,
                        'notes' => "Released reserved stock on cancellation of {$lockedOrder->order_number}.",
                    ]);
                }
            }

            if ($lockedOrder->coupon_id) {
                $coupon = Coupon::query()->where('id', $lockedOrder->coupon_id)->lockForUpdate()->first();
                if ($coupon && $coupon->used_count > 0) {
                    $coupon->decrement('used_count');
                }
            }

            $oldStatus = $lockedOrder->status;
            $lockedOrder->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            $this->auditLogService->record(
                action: 'order.cancelled',
                auditableType: Order::class,
                auditableId: $lockedOrder->id,
                actor: $actor,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => 'cancelled', 'reason' => $reason],
                request: $request
            );

            return $lockedOrder->fresh(['items', 'shippingMethod', 'coupon', 'payments', 'shipments']);
        });
    }

    /**
     * Transitions fulfillment status and creates/updates carrier shipment tracking.
     *
     * @param  array<string, mixed>  $shipmentPayload
     *
     * @throws ValidationException
     */
    public function updateFulfillmentStatus(
        Order $order,
        string $newStatus,
        array $shipmentPayload = [],
        ?User $actor = null,
        ?Request $request = null
    ): Order {
        if ($newStatus === 'cancelled') {
            return $this->cancelUnpaidOrder(
                order: $order,
                reason: (string) ($shipmentPayload['cancellation_reason'] ?? 'Cancelled by administrator.'),
                actor: $actor,
                request: $request
            );
        }

        $allowedTransitions = [
            'paid' => ['processing', 'dispatched'],
            'processing' => ['dispatched', 'delivered'],
            'dispatched' => ['delivered'],
        ];

        return DB::transaction(function () use ($order, $newStatus, $shipmentPayload, $allowedTransitions, $actor, $request): Order {
            $lockedOrder = Order::query()->where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->payment_status !== 'paid') {
                throw ValidationException::withMessages([
                    'status' => ['Unpaid orders cannot be processed or dispatched before payment verification.'],
                ]);
            }

            $allowedNext = $allowedTransitions[$lockedOrder->status] ?? [];
            if (! in_array($newStatus, $allowedNext, true)) {
                throw ValidationException::withMessages([
                    'status' => ["Cannot transition order from '{$lockedOrder->status}' to '{$newStatus}'."],
                ]);
            }

            $oldStatus = $lockedOrder->status;
            $lockedOrder->update(['status' => $newStatus]);

            if (in_array($newStatus, ['processing', 'dispatched', 'delivered'], true)) {
                $shipmentStatus = match ($newStatus) {
                    'processing' => 'packed',
                    'dispatched' => 'in_transit',
                    'delivered' => 'delivered',
                };

                $shipment = Shipment::query()->firstOrNew(['order_id' => $lockedOrder->id]);
                $shipment->carrier_name = (string) ($shipmentPayload['carrier_name'] ?? $shipment->carrier_name ?? 'ApexTrail Freight');
                if (! empty($shipmentPayload['tracking_number'])) {
                    $shipment->tracking_number = (string) $shipmentPayload['tracking_number'];
                }
                if (! empty($shipmentPayload['tracking_url'])) {
                    $shipment->tracking_url = (string) $shipmentPayload['tracking_url'];
                }
                $shipment->status = $shipmentStatus;
                if ($newStatus === 'dispatched' && ! $shipment->dispatched_at) {
                    $shipment->dispatched_at = now();
                }
                if ($newStatus === 'delivered') {
                    $shipment->dispatched_at = $shipment->dispatched_at ?? now();
                    $shipment->delivered_at = now();
                }
                $shipment->save();
            }

            $this->auditLogService->record(
                action: 'order.status_updated',
                auditableType: Order::class,
                auditableId: $lockedOrder->id,
                actor: $actor,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => $newStatus],
                request: $request
            );

            return $lockedOrder->fresh(['items', 'shippingMethod', 'coupon', 'payments', 'shipments']);
        });
    }

    /**
     * Issues a full or partial Stripe refund inside an ACID transaction and optionally
     * restores inventory on hand for returned/unshipped items.
     *
     * @throws ValidationException
     */
    public function refundOrder(
        Order $order,
        ?string $amountDecimal,
        string $reason,
        bool $restockInventory,
        User $actor,
        Request $request
    ): Order {
        return DB::transaction(function () use ($order, $amountDecimal, $reason, $restockInventory, $actor, $request): Order {
            $lockedOrder = Order::query()
                ->where('id', $order->id)
                ->with('items')
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedOrder->payment_status, ['paid', 'partially_refunded'], true)) {
                throw ValidationException::withMessages([
                    'order' => ['Only settled paid orders are eligible for refunds.'],
                ]);
            }

            $payment = Payment::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', 'succeeded')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if (! $payment) {
                throw ValidationException::withMessages([
                    'order' => ['No succeeded payment record found for this order.'],
                ]);
            }

            $paidPence = $this->pricingCalculator->toPence((string) $payment->amount);
            $alreadyRefundedPence = $this->pricingCalculator->toPence((string) $payment->refunded_amount);
            $remainingPence = max(0, $paidPence - $alreadyRefundedPence);

            if ($remainingPence <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['This payment has already been fully refunded.'],
                ]);
            }

            $requestedPence = $amountDecimal !== null
                ? $this->pricingCalculator->toPence($amountDecimal)
                : $remainingPence;

            if ($requestedPence <= 0 || $requestedPence > $remainingPence) {
                throw ValidationException::withMessages([
                    'amount' => ["Refund amount must be between 0.01 and {$this->pricingCalculator->fromPence($remainingPence)}."],
                ]);
            }

            $refundKey = "refund_{$lockedOrder->order_number}_{$alreadyRefundedPence}_{$requestedPence}";
            $gatewayRefund = $this->gateway->refundPaymentIntent(
                providerPaymentId: $payment->provider_payment_id,
                amountPence: $requestedPence,
                reason: $reason,
                idempotencyKey: $refundKey
            );

            $newTotalRefundedPence = $alreadyRefundedPence + $requestedPence;
            $newTotalRefundedDecimal = $this->pricingCalculator->fromPence($newTotalRefundedPence);
            $isFullRefund = $newTotalRefundedPence >= $paidPence;

            $payment->update([
                'refunded_amount' => $newTotalRefundedDecimal,
                'status' => $isFullRefund ? 'refunded' : 'succeeded',
            ]);

            PaymentTransaction::query()->create([
                'payment_id' => $payment->id,
                'event_type' => 'refund.succeeded',
                'provider_event_id' => $gatewayRefund['id'],
                'amount' => $this->pricingCalculator->fromPence($requestedPence),
                'status' => $gatewayRefund['status'],
                'payload' => ['reason' => $reason],
            ]);

            $lockedOrder->update([
                'payment_status' => $isFullRefund ? 'refunded' : 'partially_refunded',
                'status' => $isFullRefund ? 'refunded' : $lockedOrder->status,
            ]);

            // Restock returned/unshipped inventory on physical items when requested on full refund.
            if ($restockInventory && $isFullRefund) {
                foreach ($lockedOrder->items as $item) {
                    $inventory = Inventory::query()
                        ->where('product_variant_id', $item->product_variant_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $inventory) {
                        continue;
                    }

                    $inventory->increment('quantity_on_hand', $item->quantity);

                    StockMovement::query()->create([
                        'product_variant_id' => $item->product_variant_id,
                        'user_id' => $actor->id,
                        'movement_type' => 'return',
                        'quantity_change' => $item->quantity,
                        'balance_after' => $inventory->fresh()->availableQuantity(),
                        'reference_type' => Order::class,
                        'reference_id' => $lockedOrder->id,
                        'notes' => "Restocked units following full refund of {$lockedOrder->order_number}.",
                    ]);
                }
            }

            $this->auditLogService->record(
                action: 'order.refunded',
                auditableType: Order::class,
                auditableId: $lockedOrder->id,
                actor: $actor,
                newValues: [
                    'refunded_amount' => $this->pricingCalculator->fromPence($requestedPence),
                    'payment_status' => $lockedOrder->payment_status,
                    'restocked' => $restockInventory && $isFullRefund,
                ],
                request: $request
            );

            return $lockedOrder->fresh(['items', 'shippingMethod', 'coupon', 'payments.transactions', 'shipments']);
        });
    }
}
