<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Orders\InitiatePaymentRequest;
use App\Http\Requests\Api\V1\Orders\VerifyPaymentRequest;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\Order;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Handles payment initiation and authoritative server-side payment verification.
 * Never accepts raw PAN/CVV fields or frontend-declared payment status.
 */
class PaymentController extends ApiController
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    /**
     * Initiates (or reuses) a gateway PaymentIntent for an existing pending order.
     */
    public function initiate(InitiatePaymentRequest $request, string $orderNumber): JsonResponse
    {
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        $user = $request->user('sanctum') ?? $request->user();

        if (! $this->canAccessOrder($request, $order, $request->validated('email'))) {
            return $this->error(message: 'You are not authorized to initiate payment for this order.', status: 403);
        }

        $result = $this->paymentService->initiatePayment(
            order: $order,
            idempotencyKey: $request->validated('idempotency_key'),
            actor: $user,
            request: $request
        );

        $payment = $result['payment'];

        return $this->success(
            data: [
                'order_number' => $order->order_number,
                'provider' => $payment->provider,
                'provider_payment_id' => $payment->provider_payment_id,
                'amount' => (string) $payment->amount,
                'currency' => $payment->currency,
                'status' => $payment->status,
                'client_secret' => $result['client_secret'],
                'publishable_key' => $result['publishable_key'],
                'sandbox_driver' => $result['sandbox_driver'],
            ],
            message: 'Payment intent ready.'
        );
    }

    /**
     * Queries the payment gateway directly to verify settlement and commit inventory.
     */
    public function verify(VerifyPaymentRequest $request, string $orderNumber): JsonResponse
    {
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        $user = $request->user('sanctum') ?? $request->user();

        if (! $this->canAccessOrder($request, $order, $request->validated('email'))) {
            return $this->error(message: 'You are not authorized to verify payment for this order.', status: 403);
        }

        $payment = $this->paymentService->verifyOrderPayment(
            order: $order,
            providerPaymentId: $request->validated('provider_payment_id'),
            testPaymentMethodToken: $request->validated('payment_method_token'),
            actor: $user,
            request: $request
        );

        $freshOrder = $order->fresh(['items', 'shippingMethod', 'coupon', 'payments', 'shipments']);

        return $this->success(
            data: [
                'payment' => [
                    'id' => $payment->id,
                    'provider' => $payment->provider,
                    'provider_payment_id' => $payment->provider_payment_id,
                    'amount' => (string) $payment->amount,
                    'currency' => $payment->currency,
                    'status' => $payment->status,
                    'paid_at' => $payment->paid_at?->toIso8601String(),
                ],
                'order' => new OrderResource($freshOrder),
            ],
            message: $payment->status === 'succeeded'
                ? 'Payment verified with gateway and order confirmed.'
                : 'Payment was not completed. Please try another card or retry.'
        );
    }

    private function canAccessOrder(Request $request, Order $order, ?string $emailInput): bool
    {
        $user = $request->user('sanctum') ?? $request->user();
        if ($user && ($order->user_id === $user->id || $user->isAdmin())) {
            return true;
        }

        $candidateEmail = mb_strtolower(trim((string) ($emailInput ?: $request->query('email', ''))));

        return $candidateEmail !== '' && mb_strtolower($order->customer_email) === $candidateEmail;
    }
}
