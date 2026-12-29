<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Verifies Step 12 Cart & Checkout operations and security guarantees:
 * - Guest & authenticated cart persistence, add/update/remove, coupon rules, cart merge
 * - Negative/zero quantity rejection & unavailable product blocking
 * - Server-side price, coupon, shipping, and VAT recalculation (ignores client-submitted totals)
 * - Vehicle freight shipping validation
 * - Transactional stock reservation & duplicate order prevention via idempotency_key
 */
class CartAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_cart_add_update_remove_coupon_and_negative_quantity_validation(): void
    {
        $padVariant = ProductVariant::query()->where('sku', 'TL-SP-PAD01-STD')->firstOrFail();

        // Zero or negative quantity rejected (422)
        $this->postJson('/api/v1/cart/items', [
            'product_variant_id' => $padVariant->id,
            'quantity' => 0,
        ])->assertStatus(422);

        $this->postJson('/api/v1/cart/items', [
            'product_variant_id' => $padVariant->id,
            'quantity' => -3,
        ])->assertStatus(422);

        // Add 2 brake pad sets (£14.99 * 2 = £29.98)
        $add = $this->postJson('/api/v1/cart/items', [
            'product_variant_id' => $padVariant->id,
            'quantity' => 2,
        ])->assertStatus(200)
            ->assertJsonPath('data.item_count', 2)
            ->assertJsonPath('data.subtotal', '29.98');

        $cartToken = $add->json('meta.cart_token');
        $this->assertNotEmpty($cartToken);
        $cartItemId = $add->json('data.items.0.cart_item_id');

        // Update quantity to 8 (£14.99 * 8 = £119.92) using persisted X-Cart-Token
        $this->withHeader('X-Cart-Token', $cartToken)
            ->patchJson("/api/v1/cart/items/{$cartItemId}", ['quantity' => 8])
            ->assertStatus(200)
            ->assertJsonPath('data.subtotal', '119.92');

        // Apply seeded coupon TRAIL10DEMO (10% off orders >= £100 -> £11.99 discount)
        $this->withHeader('X-Cart-Token', $cartToken)
            ->postJson('/api/v1/cart/coupon', ['code' => 'TRAIL10DEMO'])
            ->assertStatus(200)
            ->assertJsonPath('data.discount_total', '11.99')
            ->assertJsonPath('data.grand_total', '107.93');

        // Remove coupon and remove item
        $this->withHeader('X-Cart-Token', $cartToken)
            ->deleteJson('/api/v1/cart/coupon')
            ->assertStatus(200)
            ->assertJsonPath('data.discount_total', '0.00');

        $this->withHeader('X-Cart-Token', $cartToken)
            ->deleteJson("/api/v1/cart/items/{$cartItemId}")
            ->assertStatus(200)
            ->assertJsonPath('data.item_count', 0);
    }

    public function test_unavailable_stock_blocks_cart_addition_and_checkout(): void
    {
        $padVariant = ProductVariant::query()->where('sku', 'TL-SP-PAD01-STD')->firstOrFail();

        // Add 5 units while stock is 60
        $add = $this->postJson('/api/v1/cart/items', [
            'product_variant_id' => $padVariant->id,
            'quantity' => 5,
        ])->assertStatus(200);
        $cartToken = $add->json('meta.cart_token');

        // Drop available stock to 2 on server
        Inventory::query()->where('product_variant_id', $padVariant->id)->update(['quantity_on_hand' => 2]);

        // Cart show flags item unavailable
        $this->withHeader('X-Cart-Token', $cartToken)
            ->getJson('/api/v1/cart')
            ->assertStatus(200)
            ->assertJsonPath('data.has_unavailable_items', true)
            ->assertJsonPath('data.items.0.is_available', false);

        // Checkout calculate and checkout store must block with 422
        $parcel = ShippingMethod::query()->where('code', 'uk-standard-parcel')->firstOrFail();
        $this->withHeader('X-Cart-Token', $cartToken)
            ->postJson('/api/v1/checkout/calculate', ['shipping_method_id' => $parcel->id])
            ->assertStatus(422);

        $this->withHeader('X-Cart-Token', $cartToken)
            ->postJson('/api/v1/checkout', $this->checkoutPayload($parcel->id))
            ->assertStatus(422);
    }

    public function test_checkout_ignores_client_totals_enforces_vehicle_shipping_reserves_stock_and_prevents_duplicates(): void
    {
        $bikeVariant = ProductVariant::query()->where('sku', 'AT-RF125-ORANGE')->firstOrFail();
        $initialReserved = $bikeVariant->inventory()->firstOrFail()->quantity_reserved;

        $add = $this->postJson('/api/v1/cart/items', [
            'product_variant_id' => $bikeVariant->id,
            'quantity' => 1,
        ])->assertStatus(200);
        $cartToken = $add->json('meta.cart_token');

        // Vehicle cannot ship by small parcel -> 422
        $parcel = ShippingMethod::query()->where('code', 'uk-standard-parcel')->firstOrFail();
        $this->withHeader('X-Cart-Token', $cartToken)
            ->postJson('/api/v1/checkout/calculate', ['shipping_method_id' => $parcel->id])
            ->assertStatus(422);

        // Vehicle freight (£39.95) succeeds
        $freight = ShippingMethod::query()->where('code', 'uk-vehicle-pallet')->firstOrFail();
        $this->withHeader('X-Cart-Token', $cartToken)
            ->postJson('/api/v1/checkout/calculate', ['shipping_method_id' => $freight->id])
            ->assertStatus(200)
            ->assertJsonPath('data.subtotal', '729.00')
            ->assertJsonPath('data.shipping_total', '39.95')
            ->assertJsonPath('data.grand_total', '768.95');

        // Attempt price tampering in checkout payload
        $payload = array_merge($this->checkoutPayload($freight->id), [
            'idempotency_key' => 'idem-checkout-test-001',
            'subtotal' => '0.01',
            'grand_total' => '0.01',
            'shipping_total' => '0.00',
            'discount_total' => '728.99',
        ]);

        $orderRes = $this->withHeader('X-Cart-Token', $cartToken)
            ->postJson('/api/v1/checkout', $payload)
            ->assertStatus(201)
            ->assertJsonPath('data.subtotal', '729.00')
            ->assertJsonPath('data.shipping_total', '39.95')
            ->assertJsonPath('data.grand_total', '768.95');

        $orderNumber = $orderRes->json('data.order_number');

        // Stock reserved by 1 and StockMovement recorded
        $this->assertSame($initialReserved + 1, $bikeVariant->inventory()->firstOrFail()->quantity_reserved);
        $this->assertTrue(StockMovement::query()->where('product_variant_id', $bikeVariant->id)->where('movement_type', 'reservation')->exists());

        // Retrying the exact same idempotency_key returns existing order (200) without creating a duplicate or double-reserving stock
        $retryRes = $this->withHeader('X-Cart-Token', $cartToken)
            ->postJson('/api/v1/checkout', $payload)
            ->assertStatus(200);

        $this->assertSame($orderNumber, $retryRes->json('data.order_number'));
        $this->assertSame(1, Order::query()->where('idempotency_key', 'idem-checkout-test-001')->count());
        $this->assertSame($initialReserved + 1, $bikeVariant->inventory()->firstOrFail()->quantity_reserved);

        // Order confirmation endpoint allows matching guest email and blocks wrong email
        $this->getJson("/api/v1/orders/{$orderNumber}?email=wrong@example.com")->assertStatus(403);
        $this->getJson("/api/v1/orders/{$orderNumber}?email=buyer@apextrail.example")
            ->assertStatus(200)
            ->assertJsonPath('data.order_number', $orderNumber);
    }

    public function test_authenticated_user_can_merge_guest_cart_on_login(): void
    {
        $padVariant = ProductVariant::query()->where('sku', 'TL-SP-PAD01-STD')->firstOrFail();

        $add = $this->postJson('/api/v1/cart/items', [
            'product_variant_id' => $padVariant->id,
            'quantity' => 3,
        ])->assertStatus(200);
        $guestToken = $add->json('meta.cart_token');

        $customer = User::query()->where('email', 'dev-rider@apextrail.example')->firstOrFail();
        $token = $customer->createToken('merge-test')->plainTextToken;

        // Customer already has 2 pad sets in seeded cart; merging adds 3 -> 5
        $this->withToken($token)
            ->withHeader('X-Cart-Token', $guestToken)
            ->postJson('/api/v1/cart/merge')
            ->assertStatus(200)
            ->assertJsonPath('data.item_count', 5);
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutPayload(int $shippingMethodId): array
    {
        return [
            'customer_email' => 'buyer@apextrail.example',
            'shipping_method_id' => $shippingMethodId,
            'accept_terms' => true,
            'shipping_address' => [
                'recipient_name' => 'Sam Trail',
                'phone' => '+44 7700 900999',
                'address_line_1' => '15 Offroad Way',
                'city' => 'Derby',
                'county' => 'Derbyshire',
                'postal_code' => 'DE1 1AA',
                'country_code' => 'GB',
            ],
        ];
    }
}
