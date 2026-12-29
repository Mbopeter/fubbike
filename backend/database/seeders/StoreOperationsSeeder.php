<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Discount;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Shipment;
use App\Models\ShippingAddress;
use App\Models\ShippingMethod;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Database\Seeder;

/**
 * Seeds clearly fictional shipping methods, coupons, discounts, store settings,
 * sample customer cart/wishlist/address, a sample order with payment & shipment,
 * a verified review, and an initial audit log entry.
 */
class StoreOperationsSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Shipping Methods
        $parcel = ShippingMethod::query()->updateOrCreate(
            ['code' => 'uk-standard-parcel'],
            [
                'name' => 'UK Standard Parcel Delivery',
                'description' => 'Tracked parcel courier for spare parts, helmets, and accessories.',
                'carrier_type' => 'parcel',
                'base_rate' => '6.95',
                'free_threshold' => '75.00',
                'estimated_days_min' => 2,
                'estimated_days_max' => 4,
                'requires_signature' => false,
                'is_active' => true,
            ]
        );

        $freight = ShippingMethod::query()->updateOrCreate(
            ['code' => 'uk-vehicle-pallet'],
            [
                'name' => 'UK Palletized Vehicle Delivery (Signature Required)',
                'description' => 'Specialist boxed vehicle delivery Monday–Friday with mandatory adult signature.',
                'carrier_type' => 'pallet_freight',
                'base_rate' => '39.95',
                'free_threshold' => null,
                'estimated_days_min' => 2,
                'estimated_days_max' => 5,
                'requires_signature' => true,
                'is_active' => true,
            ]
        );

        ShippingMethod::query()->updateOrCreate(
            ['code' => 'showroom-collection'],
            [
                'name' => 'Showroom Click & Collect',
                'description' => 'Collect from our demonstration depot once inspection is complete.',
                'carrier_type' => 'collection',
                'base_rate' => '0.00',
                'free_threshold' => null,
                'estimated_days_min' => 1,
                'estimated_days_max' => 2,
                'requires_signature' => true,
                'is_active' => true,
            ]
        );

        // 2. Coupons & Catalog Discounts
        $coupon = Coupon::query()->updateOrCreate(
            ['code' => 'TRAIL10DEMO'],
            [
                'description' => 'Fictional 10% off orders over £100 for development testing.',
                'type' => 'percentage',
                'value' => '10.00',
                'min_order_amount' => '100.00',
                'max_uses' => 500,
                'max_uses_per_user' => 2,
                'used_count' => 1,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonths(6),
                'is_active' => true,
            ]
        );

        $pitBike = Product::query()->where('slug', 'apextrail-rf-125-pit-bike')->first();
        if ($pitBike) {
            $discount = Discount::query()->updateOrCreate(
                ['code' => 'SEASONAL-PIT-DEMO'],
                [
                    'name' => 'Seasonal Pit Bike Promo (Demo)',
                    'type' => 'fixed',
                    'value' => '70.00',
                    'priority' => 1,
                    'starts_at' => now()->subDay(),
                    'ends_at' => now()->addMonths(3),
                    'is_active' => true,
                ]
            );
            $discount->products()->syncWithoutDetaching([$pitBike->id]);
        }

        // 3. Store Settings
        $admin = User::query()->where('email', 'dev-admin@apextrail.example')->first();
        StoreSetting::query()->updateOrCreate(
            ['key' => 'announcement_bar'],
            [
                'group' => 'storefront',
                'value' => ['enabled' => true, 'text' => 'DEMO STORE: Fictional ApexTrail development catalog — order by 2pm for sample dispatch info.'],
                'is_public' => true,
                'updated_by' => $admin?->id,
            ]
        );
        StoreSetting::query()->updateOrCreate(
            ['key' => 'currency_config'],
            [
                'group' => 'general',
                'value' => ['code' => 'GBP', 'symbol' => '£', 'vat_rate_percent' => 20],
                'is_public' => true,
                'updated_by' => $admin?->id,
            ]
        );

        // 4. Sample Customer Address, Wishlist, Cart, Order, Payment, Shipment & Review
        $customer = User::query()->where('email', 'dev-rider@apextrail.example')->first();
        $padVariant = ProductVariant::query()->where('sku', 'TL-SP-PAD01-STD')->first();
        $bikeVariant = ProductVariant::query()->where('sku', 'AT-RF125-ORANGE')->first();

        if ($customer && $padVariant && $bikeVariant && $pitBike) {
            $addressSnapshot = [
                'recipient_name' => 'Alex Mercer',
                'phone' => '+44 7700 900123',
                'address_line_1' => '42 Demo Track Lane',
                'address_line_2' => null,
                'city' => 'Melton Mowbray',
                'county' => 'Leicestershire',
                'postal_code' => 'LE13 0AA',
                'country_code' => 'GB',
            ];

            ShippingAddress::query()->updateOrCreate(
                ['user_id' => $customer->id, 'label' => 'Home (Fictional)'],
                array_merge($addressSnapshot, ['is_default' => true])
            );

            Wishlist::query()->firstOrCreate([
                'user_id' => $customer->id,
                'product_id' => $pitBike->id,
            ]);

            $cart = Cart::query()->firstOrCreate(
                ['user_id' => $customer->id],
                ['currency' => 'GBP', 'expires_at' => now()->addDays(14)]
            );
            CartItem::query()->updateOrCreate(
                ['cart_id' => $cart->id, 'product_variant_id' => $padVariant->id],
                ['quantity' => 2]
            );

            $order = Order::query()->firstOrCreate(
                ['order_number' => 'AT-2026-00001'],
                [
                    'user_id' => $customer->id,
                    'customer_email' => $customer->email,
                    'status' => 'dispatched',
                    'payment_status' => 'paid',
                    'shipping_method_id' => $freight->id,
                    'coupon_id' => $coupon->id,
                    'shipping_address_snapshot' => $addressSnapshot,
                    'billing_address_snapshot' => $addressSnapshot,
                    'subtotal' => '729.00',
                    'discount_total' => '72.90',
                    'shipping_total' => '39.95',
                    'tax_total' => '116.01',
                    'grand_total' => '696.05',
                    'customer_notes' => 'Fictional seed order for schema verification.',
                    'placed_at' => now()->subDays(2),
                ]
            );

            if ($order->wasRecentlyCreated) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $pitBike->id,
                    'product_variant_id' => $bikeVariant->id,
                    'product_name' => $pitBike->name,
                    'variant_name' => $bikeVariant->name,
                    'sku' => $bikeVariant->sku,
                    'quantity' => 1,
                    'unit_price' => '729.00',
                    'discount_amount' => '72.90',
                    'line_total' => '656.10',
                ]);

                $payment = Payment::query()->create([
                    'order_id' => $order->id,
                    'provider' => 'stripe',
                    'provider_payment_id' => 'pi_demo_seed_00001',
                    'amount' => '696.05',
                    'currency' => 'GBP',
                    'status' => 'succeeded',
                    'paid_at' => now()->subDays(2),
                ]);

                PaymentTransaction::query()->create([
                    'payment_id' => $payment->id,
                    'event_type' => 'payment_intent.succeeded',
                    'provider_event_id' => 'evt_demo_seed_00001',
                    'amount' => '696.05',
                    'status' => 'succeeded',
                    'payload' => ['note' => 'Sanitized fictional webhook seed payload'],
                ]);

                Shipment::query()->create([
                    'order_id' => $order->id,
                    'carrier_name' => 'Demo Freight UK',
                    'tracking_number' => 'DEMO-TRK-998877',
                    'status' => 'in_transit',
                    'dispatched_at' => now()->subDay(),
                ]);

                Review::query()->create([
                    'product_id' => $pitBike->id,
                    'user_id' => $customer->id,
                    'order_id' => $order->id,
                    'rating' => 5,
                    'title' => 'Solid demo pit bike build',
                    'body' => 'Fictional verified-purchase review used for development testing.',
                    'is_verified_purchase' => true,
                    'status' => 'approved',
                ]);
            }

            AuditLog::query()->firstOrCreate(
                ['action' => 'seed.initialized', 'auditable_type' => Order::class, 'auditable_id' => $order->id],
                [
                    'user_id' => $admin?->id,
                    'new_values' => ['order_number' => $order->order_number, 'note' => 'Fictional seed audit record'],
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'DatabaseSeeder',
                ]
            );
        }

        unset($parcel);
    }
}
