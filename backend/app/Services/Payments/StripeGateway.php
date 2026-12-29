<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Services\Commerce\PricingCalculatorService;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Integrates with Stripe's PaymentIntents and Refunds APIs (`stripe_api` mode)
 * and implements Stripe's HMAC-SHA256 `Stripe-Signature` webhook verification.
 *
 * Security notes:
 * - Never handles or stores raw card numbers (PAN) or CVV.
 * - Accepts only Stripe tokenized payment method IDs (`pm_...`) in sandbox flows
 *   or standard Stripe Elements client_secret confirmation.
 * - `local_test` sandbox simulation is strictly blocked in production environments.
 */
class StripeGateway
{
    public function __construct(
        private readonly PricingCalculatorService $pricingCalculator,
    ) {}

    /**
     * Determines whether the gateway should invoke live/mocked HTTP Stripe API endpoints
     * or the non-production local test-token driver (when no STRIPE_SECRET is configured).
     */
    public function isLocalTestDriver(): bool
    {
        $driver = (string) config('services.stripe.driver', 'stripe_api');
        $secret = (string) config('services.stripe.secret', '');

        if (app()->isProduction()) {
            if ($driver === 'local_test' || $secret === '') {
                throw new RuntimeException('Stripe secret key must be configured in production.');
            }

            return false;
        }

        return $driver === 'local_test' && $secret === '';
    }

    /**
     * Creates a Stripe PaymentIntent in the official sandbox/API or local test store.
     *
     * @return array{id: string, client_secret: string, status: string, amount: int, currency: string}
     */
    public function createPaymentIntent(Order $order, string $idempotencyKey): array
    {
        $amountPence = $this->pricingCalculator->toPence((string) $order->grand_total);
        $currency = strtolower((string) config('services.stripe.currency', 'gbp'));

        if ($this->isLocalTestDriver()) {
            $cacheId = 'pi_test_'.substr(hash('sha256', $order->order_number.'|'.$idempotencyKey), 0, 20);
            $payload = Cache::remember("stripe_local_test:{$cacheId}", now()->addHours(24), static function () use ($cacheId, $amountPence, $currency, $order) {
                return [
                    'id' => $cacheId,
                    'client_secret' => "{$cacheId}_secret_".Str::random(24),
                    'status' => 'requires_payment_method',
                    'amount' => $amountPence,
                    'amount_received' => 0,
                    'currency' => $currency,
                    'metadata' => [
                        'order_number' => $order->order_number,
                    ],
                ];
            });

            return [
                'id' => $payload['id'],
                'client_secret' => $payload['client_secret'],
                'status' => $payload['status'],
                'amount' => (int) $payload['amount'],
                'currency' => $payload['currency'],
            ];
        }

        $response = $this->stripeClient($idempotencyKey)->post('/payment_intents', [
            'amount' => $amountPence,
            'currency' => $currency,
            'automatic_payment_methods' => ['enabled' => 'true'],
            'receipt_email' => $order->customer_email,
            'description' => "ApexTrail Order {$order->order_number}",
            'metadata' => [
                'order_id' => (string) $order->id,
                'order_number' => $order->order_number,
            ],
        ]);

        if (! $response->successful()) {
            $msg = $response->json('error.message') ?? 'Payment gateway rejected PaymentIntent creation.';
            throw new RuntimeException((string) $msg);
        }

        $data = $response->json();

        return [
            'id' => (string) $data['id'],
            'client_secret' => (string) ($data['client_secret'] ?? ''),
            'status' => (string) $data['status'],
            'amount' => (int) $data['amount'],
            'currency' => strtolower((string) $data['currency']),
        ];
    }

    /**
     * Confirms a PaymentIntent on Stripe using a tokenized payment method (`pm_...`)
     * without accepting or touching raw PAN/CVV fields.
     *
     * @return array<string, mixed>
     */
    public function confirmWithPaymentMethodToken(
        string $providerPaymentId,
        string $paymentMethodToken,
        string $returnUrl
    ): array {
        if ($this->isLocalTestDriver()) {
            $existing = Cache::get("stripe_local_test:{$providerPaymentId}");
            if (! is_array($existing)) {
                throw new RuntimeException('Local test PaymentIntent not found.');
            }

            // Simulate official Stripe test tokens cleanly (`pm_card_chargeDeclined` vs `pm_card_visa`).
            if ($paymentMethodToken === 'pm_card_chargeDeclined') {
                $existing['status'] = 'requires_payment_method';
                $existing['amount_received'] = 0;
                $existing['last_payment_error'] = [
                    'code' => 'card_declined',
                    'message' => 'Your test card was declined.',
                ];
            } else {
                $existing['status'] = 'succeeded';
                $existing['amount_received'] = (int) $existing['amount'];
                unset($existing['last_payment_error']);
            }

            Cache::put("stripe_local_test:{$providerPaymentId}", $existing, now()->addHours(24));

            return $existing;
        }

        $response = $this->stripeClient()->post("/payment_intents/{$providerPaymentId}/confirm", [
            'payment_method' => $paymentMethodToken,
            'return_url' => $returnUrl,
        ]);

        if (! $response->successful()) {
            // Retrieve latest state even on 402 card_declined so caller handles decline safely.
            return $this->retrievePaymentIntent($providerPaymentId);
        }

        return (array) $response->json();
    }

    /**
     * Fetches the authoritative PaymentIntent state directly from Stripe servers.
     *
     * @return array<string, mixed>
     */
    public function retrievePaymentIntent(string $providerPaymentId): array
    {
        if ($this->isLocalTestDriver()) {
            $existing = Cache::get("stripe_local_test:{$providerPaymentId}");
            if (! is_array($existing)) {
                throw new RuntimeException('Local test PaymentIntent not found.');
            }

            return $existing;
        }

        $response = $this->stripeClient()->get("/payment_intents/{$providerPaymentId}");

        if (! $response->successful()) {
            $msg = $response->json('error.message') ?? 'Unable to verify payment status with gateway.';
            throw new RuntimeException((string) $msg);
        }

        return (array) $response->json();
    }

    /**
     * Requests a full or partial refund for a settled PaymentIntent.
     *
     * @return array{id: string, status: string, amount: int}
     */
    public function refundPaymentIntent(
        string $providerPaymentId,
        int $amountPence,
        string $reason,
        string $idempotencyKey
    ): array {
        if ($this->isLocalTestDriver()) {
            return [
                'id' => 're_test_'.substr(hash('sha256', $providerPaymentId.'|'.$idempotencyKey), 0, 18),
                'status' => 'succeeded',
                'amount' => $amountPence,
            ];
        }

        $response = $this->stripeClient($idempotencyKey)->post('/refunds', [
            'payment_intent' => $providerPaymentId,
            'amount' => $amountPence,
            'reason' => in_array($reason, ['duplicate', 'fraudulent', 'requested_by_customer'], true)
                ? $reason
                : 'requested_by_customer',
        ]);

        if (! $response->successful()) {
            $msg = $response->json('error.message') ?? 'Gateway refund request failed.';
            throw new RuntimeException((string) $msg);
        }

        $data = $response->json();

        return [
            'id' => (string) $data['id'],
            'status' => (string) ($data['status'] ?? 'succeeded'),
            'amount' => (int) ($data['amount'] ?? $amountPence),
        ];
    }

    /**
     * Verifies a Stripe `Stripe-Signature` header (`t=...,v1=...`) using HMAC-SHA256
     * and enforces replay timestamp tolerance before decoding the webhook payload.
     *
     * @return array<string, mixed>
     *
     * @throws HttpException
     */
    public function verifyWebhookSignature(string $rawPayload, ?string $signatureHeader): array
    {
        $secret = (string) config('services.stripe.webhook_secret', '');
        if ($secret === '') {
            throw new HttpException(500, 'Stripe webhook signing secret is not configured.');
        }

        if (! $signatureHeader) {
            throw new HttpException(400, 'Missing Stripe-Signature header.');
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $signatureHeader) as $part) {
            $pair = explode('=', trim($part), 2);
            if (count($pair) !== 2) {
                continue;
            }
            if ($pair[0] === 't' && ctype_digit($pair[1])) {
                $timestamp = (int) $pair[1];
            } elseif ($pair[0] === 'v1' && $pair[1] !== '') {
                $signatures[] = $pair[1];
            }
        }

        if ($timestamp === null || $signatures === []) {
            throw new HttpException(400, 'Malformed Stripe-Signature header.');
        }

        $tolerance = (int) config('services.stripe.webhook_tolerance', 300);
        if (abs(time() - $timestamp) > $tolerance) {
            throw new HttpException(400, 'Webhook timestamp outside tolerance window.');
        }

        $expectedSignature = hash_hmac('sha256', "{$timestamp}.{$rawPayload}", $secret);
        $matched = false;
        foreach ($signatures as $candidate) {
            if (hash_equals($expectedSignature, $candidate)) {
                $matched = true;
                break;
            }
        }

        if (! $matched) {
            throw new HttpException(400, 'Invalid Stripe webhook signature.');
        }

        $decoded = json_decode($rawPayload, true);
        if (! is_array($decoded) || empty($decoded['id']) || empty($decoded['type'])) {
            throw new HttpException(400, 'Invalid Stripe webhook JSON payload.');
        }

        return $decoded;
    }

    /**
     * Generates a valid Stripe-compatible `Stripe-Signature` header for automated tests.
     */
    public static function signWebhookPayload(string $rawPayload, string $secret, ?int $timestamp = null): string
    {
        $ts = $timestamp ?? time();
        $sig = hash_hmac('sha256', "{$ts}.{$rawPayload}", $secret);

        return "t={$ts},v1={$sig}";
    }

    private function stripeClient(?string $idempotencyKey = null): PendingRequest
    {
        $secret = (string) config('services.stripe.secret', '');
        if ($secret === '') {
            throw new RuntimeException('Stripe secret key is not configured.');
        }

        $baseUrl = rtrim((string) config('services.stripe.api_base', 'https://api.stripe.com/v1'), '/');

        $pending = Http::baseUrl($baseUrl)
            ->withBasicAuth($secret, '')
            ->asForm()
            ->acceptJson()
            ->timeout(15);

        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $pending = $pending->withHeaders(['Idempotency-Key' => $idempotencyKey]);
        }

        return $pending;
    }
}
