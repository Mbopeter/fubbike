<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Payments\StripeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Verifies Step 13 Payment & Order Management workflows and security guarantees:
 * - Official Stripe API PaymentIntents initiation & server-side verification
 * - Rejection of raw PAN/CVV fields and client-spoofed payment status
 * - Sandbox failure & clean retry flow
 * - Signed Stripe webhook HMAC verification & duplicate event idempotency
 * - Unpaid order cancellation releasing stock, order history, fulfillment tracking & refunds
 */
class PaymentAndOrderManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function createOrderForVariant(string $sku, int $qty, string $email, ?User $user = null): Order
    {
        $variant = ProductVariant::query()->where('sku', $sku)->firstOrFail();
        $method = ShippingMethod::query()
            ->where('carrier_type', $variant->product->product_type === 'vehicle' ? 'pallet_freight' : 'parcel')
            ->firstOrFail();

        if ($user) {
            Sanctum::actingAs($user);
        }

        $addRes = $this->postJson('/api/v1/cart/items', [
            'product_variant_id' => $variant->id,
            'quantity' => $qty,
        ])->assertStatus(200);

        $token = $addRes->json('meta.cart_token');
        $headers = $token ? ['X-Cart-Token' => $token] : [];

        $checkoutRes = $this->withHeaders($headers)->postJson('/api/v1/checkout', [
            'idempotency_key' => 'test-ord-'.uniqid('', true),
            'customer_email' => $email,
            'shipping_method_id' => $method->id,
            'accept_terms' => true,
            'shipping_address' => [
                'recipient_name' => 'Alex Mercer',
                'phone' => '+44 7700 900123',
                'address_line_1' => '42 Demo Track Lane',
                'city' => 'Melton Mowbray',
                'county' => 'Leicestershire',
                'postal_code' => 'LE13 0AA',
                'country_code' => 'GB',
            ],
        ])->assertStatus(201);

        return Order::query()->where('order_number', $checkoutRes->json('data.order_number'))->firstOrFail();
    }

    public function test_successful_stripe_api_payment_commits_reserved_stock_and_rejects_raw_card_fields(): void
    {
        config()->set('services.stripe.driver', 'stripe_api');
        config()->set('services.stripe.secret', 'sk_test_mock_sandbox_key');
        config()->set('services.stripe.webhook_secret', 'whsec_test_secret');

        $variant = ProductVariant::query()->where('sku', 'TL-SP-PAD01-STD')->firstOrFail();
        $initialInventory = Inventory::query()->where('product_variant_id', $variant->id)->firstOrFail();
        $initialOnHand = $initialInventory->quantity_on_hand;
        $initialReserved = $initialInventory->quantity_reserved;

        $order = $this->createOrderForVariant('TL-SP-PAD01-STD', 2, 'stripe-buyer@example.com');
        $inventoryBefore = $initialInventory->fresh();
        $this->assertSame($initialOnHand, $inventoryBefore->quantity_on_hand);
        $this->assertSame($initialReserved + 2, $inventoryBefore->quantity_reserved);

        // Security check: raw PAN / CVV fields rejected with 422
        $this->postJson("/api/v1/orders/{$order->order_number}/payments", [
            'email' => 'stripe-buyer@example.com',
            'card_number' => '4242424242424242',
            'cvv' => '123',
        ])->assertStatus(422);

        Http::fake([
            'https://api.stripe.com/v1/payment_intents' => Http::response([
                'id' => 'pi_stripe_test_123',
                'client_secret' => 'pi_stripe_test_123_secret_abc',
                'status' => 'requires_payment_method',
                'amount' => 3693, // £14.99 * 2 + £6.95 shipping = £36.93
                'currency' => 'gbp',
            ], 200),
            'https://api.stripe.com/v1/payment_intents/pi_stripe_test_123' => Http::response([
                'id' => 'pi_stripe_test_123',
                'status' => 'succeeded',
                'amount' => 3693,
                'amount_received' => 3693,
                'currency' => 'gbp',
            ], 200),
        ]);

        // Initiate PaymentIntent
        $init = $this->postJson("/api/v1/orders/{$order->order_number}/payments", [
            'email' => 'stripe-buyer@example.com',
        ])->assertStatus(200);

        $init->assertJsonPath('data.provider_payment_id', 'pi_stripe_test_123')
            ->assertJsonPath('data.amount', '36.93');

        // Security check: client cannot spoof payment_status or amount on verify endpoint
        $this->postJson("/api/v1/orders/{$order->order_number}/payments/verify", [
            'email' => 'stripe-buyer@example.com',
            'payment_status' => 'paid',
            'amount' => '0.01',
        ])->assertStatus(422);

        // Server-side verification queries Stripe directly and commits reserved stock
        $verify = $this->postJson("/api/v1/orders/{$order->order_number}/payments/verify", [
            'email' => 'stripe-buyer@example.com',
            'provider_payment_id' => 'pi_stripe_test_123',
        ])->assertStatus(200);

        $verify->assertJsonPath('data.payment.status', 'succeeded')
            ->assertJsonPath('data.order.status', 'paid')
            ->assertJsonPath('data.order.payment_status', 'paid');

        $inventoryAfter = $inventoryBefore->fresh();
        $this->assertSame($initialOnHand - 2, $inventoryAfter->quantity_on_hand);
        $this->assertSame($initialReserved, $inventoryAfter->quantity_reserved);

        $this->assertDatabaseHas('stock_movements', [
            'product_variant_id' => $variant->id,
            'movement_type' => 'sale',
            'reference_id' => $order->id,
        ]);
    }

    public function test_failed_sandbox_payment_preserves_inventory_and_allows_retry_with_visa_token(): void
    {
        config()->set('services.stripe.driver', 'local_test');
        config()->set('services.stripe.secret', '');

        $order = $this->createOrderForVariant('AT-RF125-ORANGE', 1, 'rider-retry@example.com');
        $variant = ProductVariant::query()->where('sku', 'AT-RF125-ORANGE')->firstOrFail();

        $init = $this->postJson("/api/v1/orders/{$order->order_number}/payments", [
            'email' => 'rider-retry@example.com',
        ])->assertStatus(200);

        $piId = $init->json('data.provider_payment_id');

        // Step 1: Declined test card fails safely without releasing reserved hold
        $failed = $this->postJson("/api/v1/orders/{$order->order_number}/payments/verify", [
            'email' => 'rider-retry@example.com',
            'provider_payment_id' => $piId,
            'payment_method_token' => 'pm_card_chargeDeclined',
        ])->assertStatus(200);

        $failed->assertJsonPath('data.payment.status', 'failed')
            ->assertJsonPath('data.order.payment_status', 'failed')
            ->assertJsonPath('data.order.status', 'pending_payment');

        $inventoryMid = Inventory::query()->where('product_variant_id', $variant->id)->firstOrFail();
        $this->assertSame(12, $inventoryMid->quantity_on_hand);
        $this->assertSame(1, $inventoryMid->quantity_reserved);

        // Step 2: Retry with Visa test card token succeeds and commits stock
        $retried = $this->postJson("/api/v1/orders/{$order->order_number}/payments/verify", [
            'email' => 'rider-retry@example.com',
            'provider_payment_id' => $piId,
            'payment_method_token' => 'pm_card_visa',
        ])->assertStatus(200);

        $retried->assertJsonPath('data.payment.status', 'succeeded')
            ->assertJsonPath('data.order.payment_status', 'paid')
            ->assertJsonPath('data.order.status', 'paid');

        $inventoryAfter = $inventoryMid->fresh();
        $this->assertSame(11, $inventoryAfter->quantity_on_hand);
        $this->assertSame(0, $inventoryAfter->quantity_reserved);
    }

    public function test_webhook_verifies_signature_and_deduplicates_duplicate_notifications(): void
    {
        config()->set('services.stripe.driver', 'local_test');
        config()->set('services.stripe.secret', '');
        $webhookSecret = 'whsec_test_signing_key_999';
        config()->set('services.stripe.webhook_secret', $webhookSecret);

        $variant = ProductVariant::query()->where('sku', 'TL-SP-PAD01-STD')->firstOrFail();
        $initialInv = Inventory::query()->where('product_variant_id', $variant->id)->firstOrFail();
        $initialOnHand = $initialInv->quantity_on_hand;
        $initialReserved = $initialInv->quantity_reserved;

        $order = $this->createOrderForVariant('TL-SP-PAD01-STD', 3, 'webhook@example.com');

        $init = $this->postJson("/api/v1/orders/{$order->order_number}/payments", [
            'email' => 'webhook@example.com',
        ])->assertStatus(200);
        $piId = $init->json('data.provider_payment_id');

        $payload = json_encode([
            'id' => 'evt_stripe_1001',
            'type' => 'payment_intent.succeeded',
            'data' => [
                'object' => [
                    'id' => $piId,
                    'status' => 'succeeded',
                    'amount' => 5192,
                    'amount_received' => 5192,
                    'currency' => 'gbp',
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        // Unsigned / forged webhook rejected (400)
        $this->call(
            'POST',
            '/api/v1/webhooks/stripe',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => 't=12345,v1=invalid'],
            $payload
        )->assertStatus(400);

        $validSig = StripeGateway::signWebhookPayload($payload, $webhookSecret);

        // First signed delivery processes payment and commits stock
        $first = $this->call(
            'POST',
            '/api/v1/webhooks/stripe',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $validSig],
            $payload
        );
        $first->assertStatus(200)->assertJsonPath('data.processed', true)->assertJsonPath('data.duplicate', false);

        $inventoryAfterFirst = Inventory::query()->where('product_variant_id', $variant->id)->firstOrFail();
        $this->assertSame($initialOnHand - 3, $inventoryAfterFirst->quantity_on_hand);
        $this->assertSame($initialReserved, $inventoryAfterFirst->quantity_reserved);

        // Duplicate delivery with identical event ID is acknowledged without double processing
        $second = $this->call(
            'POST',
            '/api/v1/webhooks/stripe',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $validSig],
            $payload
        );
        $second->assertStatus(200)->assertJsonPath('data.duplicate', true)->assertJsonPath('data.processed', false);

        $inventoryAfterSecond = $inventoryAfterFirst->fresh();
        $this->assertSame($initialOnHand - 3, $inventoryAfterSecond->quantity_on_hand);
        $this->assertSame(1, PaymentTransaction::query()->where('provider_event_id', 'evt_stripe_1001')->count());
        $this->assertSame(1, StockMovement::query()->where('reference_id', $order->id)->where('movement_type', 'sale')->count());
    }

    public function test_unpaid_order_cancellation_releases_stock_and_admin_manages_fulfillment_and_refund(): void
    {
        config()->set('services.stripe.driver', 'local_test');
        config()->set('services.stripe.secret', '');

        $customer = User::query()->where('email', 'dev-rider@apextrail.example')->firstOrFail();
        $admin = User::query()->where('email', 'dev-admin@apextrail.example')->firstOrFail();
        Cart::query()->where('user_id', $customer->id)->delete();

        $variant = ProductVariant::query()->where('sku', 'TL-SP-PAD01-STD')->firstOrFail();
        $initialReserved = Inventory::query()->where('product_variant_id', $variant->id)->value('quantity_reserved');

        // 1. Customer places an unpaid order, views order history, and cancels it
        $unpaidOrder = $this->createOrderForVariant('TL-SP-PAD01-STD', 2, $customer->email, $customer);
        $this->assertSame($initialReserved + 2, Inventory::query()->where('product_variant_id', $variant->id)->value('quantity_reserved'));

        Sanctum::actingAs($customer);
        $this->getJson('/api/v1/account/orders')
            ->assertStatus(200)
            ->assertJsonPath('data.0.order_number', $unpaidOrder->order_number);

        $cancelRes = $this->postJson("/api/v1/account/orders/{$unpaidOrder->order_number}/cancel", [
            'reason' => 'Changed mind before paying.',
        ])->assertStatus(200);

        $cancelRes->assertJsonPath('data.status', 'cancelled');
        $this->assertSame($initialReserved, Inventory::query()->where('product_variant_id', $variant->id)->value('quantity_reserved'));
        $this->assertDatabaseHas('stock_movements', [
            'product_variant_id' => $variant->id,
            'movement_type' => 'release',
            'reference_id' => $unpaidOrder->id,
        ]);

        // 2. Customer creates and pays a second order
        $paidOrder = $this->createOrderForVariant('AT-RF125-ORANGE', 1, $customer->email, $customer);
        $pitVariant = ProductVariant::query()->where('sku', 'AT-RF125-ORANGE')->firstOrFail();

        $init = $this->postJson("/api/v1/orders/{$paidOrder->order_number}/payments")->assertStatus(200);
        $this->postJson("/api/v1/orders/{$paidOrder->order_number}/payments/verify", [
            'provider_payment_id' => $init->json('data.provider_payment_id'),
            'payment_method_token' => 'pm_card_visa',
        ])->assertStatus(200);

        $this->assertSame(11, Inventory::query()->where('product_variant_id', $pitVariant->id)->value('quantity_on_hand'));

        // Customer cannot access admin order/refund/payment monitoring endpoints
        $this->getJson('/api/v1/admin/orders')->assertStatus(403);
        $this->postJson("/api/v1/admin/orders/{$paidOrder->id}/refund")->assertStatus(403);
        $this->getJson('/api/v1/admin/payments')->assertStatus(403);

        // 3. Admin updates fulfillment & shipment tracking, checks payments, then issues full refund with restock
        Sanctum::actingAs($admin);

        $this->patchJson("/api/v1/admin/orders/{$paidOrder->id}/status", [
            'status' => 'processing',
        ])->assertStatus(200)->assertJsonPath('data.status', 'processing');

        $this->patchJson("/api/v1/admin/orders/{$paidOrder->id}/status", [
            'status' => 'dispatched',
            'carrier_name' => 'Palletways UK',
            'tracking_number' => 'PW-998877',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'dispatched')
            ->assertJsonPath('data.shipments.0.tracking_number', 'PW-998877');

        $this->getJson('/api/v1/admin/payments')
            ->assertStatus(200)
            ->assertJsonPath('data.0.status', 'succeeded');

        $refundRes = $this->postJson("/api/v1/admin/orders/{$paidOrder->id}/refund", [
            'reason' => 'requested_by_customer',
            'restock' => true,
        ])->assertStatus(200);

        $refundRes->assertJsonPath('data.status', 'refunded')
            ->assertJsonPath('data.payment_status', 'refunded');

        $this->assertSame(12, Inventory::query()->where('product_variant_id', $pitVariant->id)->value('quantity_on_hand'));
        $this->assertDatabaseHas('stock_movements', [
            'product_variant_id' => $pitVariant->id,
            'movement_type' => 'return',
            'reference_id' => $paidOrder->id,
        ]);
        $this->assertSame(1, Payment::query()->where('order_id', $paidOrder->id)->where('status', 'refunded')->count());
    }
}
