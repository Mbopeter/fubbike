<?php

namespace App\Services\Payments;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\Commerce\PricingCalculatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Coordinates transactional payment initiation, server-verified payment settlement,
 * idempotent Stripe webhook processing, and reserved-to-sold stock commits.
 */
class PaymentService
{
    public function __construct(
        private readonly StripeGateway $gateway,
        private readonly PricingCalculatorService $pricingCalculator,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Initiates or reuses a Stripe PaymentIntent for an unpaid order using server-calculated totals.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function initiatePayment(Order $order, ?string $idempotencyKey = null, ?User $actor = null, ?Request $request = null): array
    {
        return DB::transaction(function () use ($order, $idempotencyKey, $actor, $request): array {
            $lockedOrder = Order::query()
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->payment_status === 'paid' || $lockedOrder->status === 'paid') {
                throw ValidationException::withMessages(['order' => ['This order has already been paid.']]);
            }

            if (in_array($lockedOrder->status, ['cancelled', 'refunded'], true)) {
                throw ValidationException::withMessages(['order' => ['Cancelled or refunded orders cannot be paid.']]);
            }

            $existingPending = Payment::query()
                ->where('order_id', $lockedOrder->id)
                ->whereIn('status', ['pending', 'requires_action'])
                ->lockForUpdate()
                ->latest('id')
                ->first();

            // Reuse open intent if one already matches the order total to prevent orphan intents.
            if ($existingPending && bccomp((string) $existingPending->amount, (string) $lockedOrder->grand_total, 2) === 0) {
                $gatewayData = $this->gateway->retrievePaymentIntent($existingPending->provider_payment_id);

                return [
                    'payment' => $existingPending,
                    'client_secret' => $gatewayData['client_secret'] ?? null,
                    'publishable_key' => config('services.stripe.key'),
                    'sandbox_driver' => $this->gateway->isLocalTestDriver() ? 'local_test' : 'stripe_api',
                ];
            }

            $resolvedKey = $idempotencyKey ?: "pay_init_{$lockedOrder->order_number}_".($lockedOrder->payments()->count() + 1);
            $intent = $this->gateway->createPaymentIntent($lockedOrder, $resolvedKey);

            $payment = Payment::query()->create([
                'order_id' => $lockedOrder->id,
                'provider' => 'stripe',
                'provider_payment_id' => $intent['id'],
                'amount' => $lockedOrder->grand_total,
                'refunded_amount' => '0.00',
                'currency' => strtoupper($intent['currency']),
                'status' => $intent['status'] === 'requires_action' ? 'requires_action' : 'pending',
            ]);

            PaymentTransaction::query()->create([
                'payment_id' => $payment->id,
                'event_type' => 'payment_intent.created',
                'provider_event_id' => "init_{$intent['id']}",
                'amount' => $lockedOrder->grand_total,
                'status' => $intent['status'],
                'payload' => [
                    'provider_payment_id' => $intent['id'],
                    'currency' => $intent['currency'],
                    'gateway_status' => $intent['status'],
                ],
            ]);

            $this->auditLogService->record(
                action: 'payment.initiated',
                auditableType: Payment::class,
                auditableId: $payment->id,
                actor: $actor,
                newValues: [
                    'order_number' => $lockedOrder->order_number,
                    'provider_payment_id' => $payment->provider_payment_id,
                    'amount' => $payment->amount,
                ],
                request: $request
            );

            return [
                'payment' => $payment,
                'client_secret' => $intent['client_secret'] ?? null,
                'publishable_key' => config('services.stripe.key'),
                'sandbox_driver' => $this->gateway->isLocalTestDriver() ? 'local_test' : 'stripe_api',
            ];
        });
    }

    /**
     * Verifies payment state directly with the payment gateway (never trusting client status)
     * and atomically settles the order + commits reserved inventory on success.
     *
     * @throws ValidationException
     */
    public function verifyOrderPayment(
        Order $order,
        ?string $providerPaymentId = null,
        ?string $testPaymentMethodToken = null,
        ?User $actor = null,
        ?Request $request = null
    ): Payment {
        $paymentQuery = Payment::query()->where('order_id', $order->id);
        if ($providerPaymentId) {
            $paymentQuery->where('provider_payment_id', $providerPaymentId);
        }

        $payment = $paymentQuery->latest('id')->first();
        if (! $payment) {
            throw ValidationException::withMessages(['payment' => ['No payment attempt found for this order.']]);
        }

        if ($payment->status === 'succeeded') {
            return $payment->fresh(['transactions', 'order']);
        }

        if ($testPaymentMethodToken !== null) {
            $returnUrl = rtrim((string) config('app.frontend_url', 'http://localhost:3000'), '/')
                ."/checkout/confirmation/{$order->order_number}";
            $this->gateway->confirmWithPaymentMethodToken(
                $payment->provider_payment_id,
                $testPaymentMethodToken,
                $returnUrl
            );
        }

        // Authoritative gateway verification — client request body cannot override this state.
        $gatewayIntent = $this->gateway->retrievePaymentIntent($payment->provider_payment_id);
        $gatewayStatus = (string) ($gatewayIntent['status'] ?? 'unknown');

        if ($gatewayStatus === 'succeeded') {
            $expectedPence = $this->pricingCalculator->toPence((string) $payment->amount);
            $receivedPence = (int) ($gatewayIntent['amount_received'] ?? $gatewayIntent['amount'] ?? 0);
            $gatewayCurrency = strtoupper((string) ($gatewayIntent['currency'] ?? ''));

            if ($receivedPence < $expectedPence || $gatewayCurrency !== strtoupper($payment->currency)) {
                throw ValidationException::withMessages([
                    'payment' => ['Gateway settled amount or currency does not match authoritative order total.'],
                ]);
            }

            return $this->markPaymentSucceeded(
                payment: $payment,
                providerEventId: "verify_succeeded_{$payment->provider_payment_id}",
                eventPayload: $gatewayIntent,
                actor: $actor,
                request: $request
            );
        }

        if (in_array($gatewayStatus, ['requires_payment_method', 'canceled'], true)) {
            $failureMessage = (string) ($gatewayIntent['last_payment_error']['message'] ?? 'Payment was declined by the gateway.');
            $eventId = 'verify_failed_'.$payment->provider_payment_id.'_'.md5(json_encode($gatewayIntent['last_payment_error'] ?? $gatewayStatus));

            return $this->markPaymentFailed(
                payment: $payment,
                providerEventId: $eventId,
                failureReason: $failureMessage,
                eventPayload: $gatewayIntent,
                actor: $actor,
                request: $request
            );
        }

        return $payment->fresh(['transactions', 'order']);
    }

    /**
     * Verifies and processes an incoming Stripe webhook idempotently.
     *
     * @return array{event_id: string, event_type: string, duplicate: bool, processed: bool}
     */
    public function processStripeWebhook(string $rawPayload, ?string $signatureHeader, Request $request): array
    {
        $event = $this->gateway->verifyWebhookSignature($rawPayload, $signatureHeader);
        $eventId = (string) $event['id'];
        $eventType = (string) $event['type'];
        $object = (array) ($event['data']['object'] ?? []);

        return DB::transaction(function () use ($eventId, $eventType, $object, $request): array {
            // Replay/idempotency guard: duplicate provider_event_id returns cleanly without side effects.
            $alreadyProcessed = PaymentTransaction::query()
                ->where('provider_event_id', $eventId)
                ->lockForUpdate()
                ->exists();

            if ($alreadyProcessed) {
                return [
                    'event_id' => $eventId,
                    'event_type' => $eventType,
                    'duplicate' => true,
                    'processed' => false,
                ];
            }

            $providerPaymentId = (string) ($object['payment_intent'] ?? $object['id'] ?? '');
            $payment = $providerPaymentId !== ''
                ? Payment::query()->where('provider_payment_id', $providerPaymentId)->lockForUpdate()->first()
                : null;

            if (! $payment) {
                return [
                    'event_id' => $eventId,
                    'event_type' => $eventType,
                    'duplicate' => false,
                    'processed' => false,
                ];
            }

            match ($eventType) {
                'payment_intent.succeeded' => $this->handleWebhookSucceeded($payment, $eventId, $object, $request),
                'payment_intent.payment_failed' => $this->markPaymentFailed(
                    payment: $payment,
                    providerEventId: $eventId,
                    failureReason: (string) ($object['last_payment_error']['message'] ?? 'Payment failed via webhook.'),
                    eventPayload: $object,
                    actor: null,
                    request: $request
                ),
                'charge.refunded' => $this->handleExternalRefundWebhook($payment, $eventId, $object, $request),
                default => null,
            };

            return [
                'event_id' => $eventId,
                'event_type' => $eventType,
                'duplicate' => false,
                'processed' => true,
            ];
        });
    }

    /**
     * Atomically marks payment/order as paid and commits reserved inventory to `sale`.
     *
     * @param  array<string, mixed>  $eventPayload
     */
    public function markPaymentSucceeded(
        Payment $payment,
        string $providerEventId,
        array $eventPayload = [],
        ?User $actor = null,
        ?Request $request = null
    ): Payment {
        return DB::transaction(function () use ($payment, $providerEventId, $eventPayload, $actor, $request): Payment {
            $lockedPayment = Payment::query()->where('id', $payment->id)->lockForUpdate()->firstOrFail();
            $lockedOrder = Order::query()
                ->where('id', $lockedPayment->order_id)
                ->with('items')
                ->lockForUpdate()
                ->firstOrFail();

            if (! PaymentTransaction::query()->where('provider_event_id', $providerEventId)->lockForUpdate()->exists()) {
                PaymentTransaction::query()->create([
                    'payment_id' => $lockedPayment->id,
                    'event_type' => 'payment_intent.succeeded',
                    'provider_event_id' => $providerEventId,
                    'amount' => $lockedPayment->amount,
                    'status' => 'succeeded',
                    'payload' => $this->sanitizeEventPayload($eventPayload),
                ]);
            }

            if ($lockedOrder->payment_status === 'paid') {
                return $lockedPayment->fresh(['transactions', 'order']);
            }

            $lockedPayment->update([
                'status' => 'succeeded',
                'paid_at' => $lockedPayment->paid_at ?? now(),
            ]);

            $lockedOrder->update([
                'payment_status' => 'paid',
                'status' => $lockedOrder->status === 'pending_payment' ? 'paid' : $lockedOrder->status,
            ]);

            // Commit previously reserved units: deduct both reserved counter and physical stock on hand.
            foreach ($lockedOrder->items as $item) {
                $inventory = Inventory::query()
                    ->where('product_variant_id', $item->product_variant_id)
                    ->lockForUpdate()
                    ->first();

                if (! $inventory) {
                    continue;
                }

                $reservedDecrement = min($inventory->quantity_reserved, $item->quantity);
                $onHandDecrement = min($inventory->quantity_on_hand, $item->quantity);

                $inventory->decrement('quantity_reserved', $reservedDecrement);
                $inventory->decrement('quantity_on_hand', $onHandDecrement);

                StockMovement::query()->create([
                    'product_variant_id' => $item->product_variant_id,
                    'user_id' => $actor?->id,
                    'movement_type' => 'sale',
                    'quantity_change' => -$onHandDecrement,
                    'balance_after' => $inventory->fresh()->availableQuantity(),
                    'reference_type' => Order::class,
                    'reference_id' => $lockedOrder->id,
                    'notes' => "Committed physical stock on verified payment for order {$lockedOrder->order_number}.",
                ]);
            }

            $this->auditLogService->record(
                action: 'payment.succeeded',
                auditableType: Order::class,
                auditableId: $lockedOrder->id,
                actor: $actor,
                newValues: [
                    'order_number' => $lockedOrder->order_number,
                    'provider_payment_id' => $lockedPayment->provider_payment_id,
                    'amount' => $lockedPayment->amount,
                ],
                request: $request
            );

            return $lockedPayment->fresh(['transactions', 'order']);
        });
    }

    /**
     * Records a failed payment without releasing stock prematurely, allowing safe retry
     * while the order remains pending payment.
     *
     * @param  array<string, mixed>  $eventPayload
     */
    public function markPaymentFailed(
        Payment $payment,
        string $providerEventId,
        string $failureReason,
        array $eventPayload = [],
        ?User $actor = null,
        ?Request $request = null
    ): Payment {
        return DB::transaction(function () use ($payment, $providerEventId, $failureReason, $eventPayload, $actor, $request): Payment {
            $lockedPayment = Payment::query()->where('id', $payment->id)->lockForUpdate()->firstOrFail();
            $lockedOrder = Order::query()->where('id', $lockedPayment->order_id)->lockForUpdate()->firstOrFail();

            if (! PaymentTransaction::query()->where('provider_event_id', $providerEventId)->lockForUpdate()->exists()) {
                PaymentTransaction::query()->create([
                    'payment_id' => $lockedPayment->id,
                    'event_type' => 'payment_intent.payment_failed',
                    'provider_event_id' => $providerEventId,
                    'amount' => $lockedPayment->amount,
                    'status' => 'failed',
                    'payload' => array_merge($this->sanitizeEventPayload($eventPayload), [
                        'failure_reason' => $failureReason,
                    ]),
                ]);
            }

            if ($lockedOrder->payment_status !== 'paid') {
                $lockedPayment->update(['status' => 'failed']);
                $lockedOrder->update(['payment_status' => 'failed']);
            }

            $this->auditLogService->record(
                action: 'payment.failed',
                auditableType: Order::class,
                auditableId: $lockedOrder->id,
                actor: $actor,
                newValues: [
                    'order_number' => $lockedOrder->order_number,
                    'provider_payment_id' => $lockedPayment->provider_payment_id,
                    'reason' => $failureReason,
                ],
                request: $request
            );

            return $lockedPayment->fresh(['transactions', 'order']);
        });
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function handleWebhookSucceeded(Payment $payment, string $eventId, array $object, Request $request): void
    {
        $expectedPence = $this->pricingCalculator->toPence((string) $payment->amount);
        $receivedPence = (int) ($object['amount_received'] ?? $object['amount'] ?? 0);

        if ($receivedPence < $expectedPence) {
            return;
        }

        $this->markPaymentSucceeded($payment, $eventId, $object, null, $request);
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function handleExternalRefundWebhook(Payment $payment, string $eventId, array $object, Request $request): void
    {
        $refundedPence = (int) ($object['amount_refunded'] ?? 0);
        $paidPence = $this->pricingCalculator->toPence((string) $payment->amount);
        $refundedDecimal = $this->pricingCalculator->fromPence(min($paidPence, max(0, $refundedPence)));
        $isFullRefund = $refundedPence >= $paidPence;

        PaymentTransaction::query()->create([
            'payment_id' => $payment->id,
            'event_type' => 'charge.refunded',
            'provider_event_id' => $eventId,
            'amount' => $refundedDecimal,
            'status' => 'succeeded',
            'payload' => $this->sanitizeEventPayload($object),
        ]);

        $payment->update([
            'refunded_amount' => $refundedDecimal,
            'status' => $isFullRefund ? 'refunded' : $payment->status,
        ]);

        $order = Order::query()->where('id', $payment->order_id)->lockForUpdate()->first();
        if ($order) {
            $order->update([
                'payment_status' => $isFullRefund ? 'refunded' : 'partially_refunded',
                'status' => $isFullRefund ? 'refunded' : $order->status,
            ]);

            $this->auditLogService->record(
                action: 'payment.webhook_refund',
                auditableType: Order::class,
                auditableId: $order->id,
                newValues: ['refunded_amount' => $refundedDecimal],
                request: $request
            );
        }
    }

    /**
     * Strips verbose gateway blobs so only safe non-card diagnostic metadata is persisted.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function sanitizeEventPayload(array $payload): array
    {
        return array_filter([
            'id' => $payload['id'] ?? null,
            'status' => $payload['status'] ?? null,
            'amount' => $payload['amount'] ?? null,
            'amount_received' => $payload['amount_received'] ?? null,
            'currency' => $payload['currency'] ?? null,
            'error_code' => $payload['last_payment_error']['code'] ?? null,
        ], static fn ($value) => $value !== null);
    }
}
