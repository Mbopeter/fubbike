<?php

namespace Tests\Unit;

use App\Services\Commerce\PricingCalculatorService;
use App\Services\Payments\StripeGateway;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Unit tests for Stripe HMAC-SHA256 webhook signature validation, replay window checks,
 * and strict non-production safety guards (Steps 13 & 15).
 */
class StripeGatewayUnitTest extends TestCase
{
    public function test_verifies_valid_signed_webhook_payload(): void
    {
        config()->set('services.stripe.webhook_secret', 'whsec_unit_secret_123');
        config()->set('services.stripe.webhook_tolerance', 300);

        $gateway = new StripeGateway(new PricingCalculatorService);
        $raw = json_encode(['id' => 'evt_unit_1', 'type' => 'payment_intent.succeeded'], JSON_THROW_ON_ERROR);
        $sig = StripeGateway::signWebhookPayload($raw, 'whsec_unit_secret_123');

        $decoded = $gateway->verifyWebhookSignature($raw, $sig);

        $this->assertSame('evt_unit_1', $decoded['id']);
        $this->assertSame('payment_intent.succeeded', $decoded['type']);
    }

    public function test_rejects_expired_webhook_timestamp_replay(): void
    {
        config()->set('services.stripe.webhook_secret', 'whsec_unit_secret_123');
        config()->set('services.stripe.webhook_tolerance', 300);

        $gateway = new StripeGateway(new PricingCalculatorService);
        $raw = json_encode(['id' => 'evt_unit_old', 'type' => 'payment_intent.succeeded'], JSON_THROW_ON_ERROR);
        $oldTs = time() - 600;
        $sig = StripeGateway::signWebhookPayload($raw, 'whsec_unit_secret_123', $oldTs);

        $this->expectException(HttpException::class);
        $gateway->verifyWebhookSignature($raw, $sig);
    }

    public function test_rejects_tampered_webhook_payload(): void
    {
        config()->set('services.stripe.webhook_secret', 'whsec_unit_secret_123');
        config()->set('services.stripe.webhook_tolerance', 300);

        $gateway = new StripeGateway(new PricingCalculatorService);
        $original = json_encode(['id' => 'evt_unit_1', 'type' => 'payment_intent.succeeded'], JSON_THROW_ON_ERROR);
        $sig = StripeGateway::signWebhookPayload($original, 'whsec_unit_secret_123');
        $tampered = json_encode(['id' => 'evt_unit_1', 'type' => 'charge.refunded'], JSON_THROW_ON_ERROR);

        $this->expectException(HttpException::class);
        $gateway->verifyWebhookSignature($tampered, $sig);
    }
}
