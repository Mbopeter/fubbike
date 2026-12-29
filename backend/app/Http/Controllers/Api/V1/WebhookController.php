<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Receives signed payment notifications from Stripe (`POST /api/v1/webhooks/stripe`).
 * Relies on Stripe HMAC-SHA256 `Stripe-Signature` verification rather than browser sessions.
 */
class WebhookController extends ApiController
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    public function stripe(Request $request): JsonResponse
    {
        $result = $this->paymentService->processStripeWebhook(
            rawPayload: $request->getContent(),
            signatureHeader: $request->header('Stripe-Signature'),
            request: $request
        );

        return $this->success(
            data: $result,
            message: $result['duplicate']
                ? 'Duplicate webhook event ignored idempotently.'
                : 'Stripe webhook processed.'
        );
    }
}
