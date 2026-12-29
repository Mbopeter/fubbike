<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates `shipping_addresses`, `shipping_methods`, `orders`, `order_items`,
 * `payments`, `payment_transactions`, and `shipments`.
 * Historical order, payment, and line-item records are immutable snapshots and
 * use `restrictOnDelete()` toward catalog/shipping references.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('label', 60)->nullable();
            $table->string('recipient_name', 120);
            $table->string('phone', 30);
            $table->string('address_line_1', 180);
            $table->string('address_line_2', 180)->nullable();
            $table->string('city', 100);
            $table->string('county', 100)->nullable();
            $table->string('postal_code', 20);
            $table->char('country_code', 2)->default('GB');
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_default']);
        });

        Schema::create('shipping_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 60)->unique();
            $table->string('description', 255)->nullable();
            // Vehicle deliveries require palletized freight + signature, unlike small parcel spares.
            $table->enum('carrier_type', ['parcel', 'pallet_freight', 'collection'])->default('parcel');
            $table->decimal('base_rate', 12, 2);
            $table->decimal('free_threshold', 12, 2)->nullable();
            $table->unsignedSmallInteger('estimated_days_min')->default(1);
            $table->unsignedSmallInteger('estimated_days_max')->default(3);
            $table->boolean('requires_signature')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 40)->unique();
            // Null-on-delete allows preserving financial order history if a user account is deleted.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_email', 160)->index();
            $table->enum('status', [
                'pending_payment',
                'paid',
                'processing',
                'dispatched',
                'delivered',
                'cancelled',
                'refunded',
            ])->default('pending_payment');
            $table->enum('payment_status', [
                'unpaid',
                'paid',
                'partially_refunded',
                'refunded',
                'failed',
            ])->default('unpaid');
            $table->foreignId('shipping_method_id')->constrained('shipping_methods')->restrictOnDelete();
            $table->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();
            // Immutable address snapshots prevent later address-book edits from altering past invoices.
            $table->json('shipping_address_snapshot');
            $table->json('billing_address_snapshot');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_total', 12, 2)->default(0.00);
            $table->decimal('shipping_total', 12, 2)->default(0.00);
            $table->decimal('tax_total', 12, 2)->default(0.00);
            $table->decimal('grand_total', 12, 2);
            $table->text('customer_notes')->nullable();
            $table->timestamp('placed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'placed_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('product_variant_id')->constrained('product_variants')->restrictOnDelete();
            // Snapshot fields preserve exact SKU/name/price even if catalog items change later.
            $table->string('product_name', 180);
            $table->string('variant_name', 140);
            $table->string('sku', 80);
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('line_total', 12, 2);
            $table->timestamps();

            $table->index('order_id');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('provider', 40)->default('stripe');
            $table->string('provider_payment_id', 160)->unique();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('GBP');
            $table->enum('status', ['pending', 'requires_action', 'succeeded', 'failed', 'refunded'])
                ->default('pending')
                ->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });

        // Stores idempotent webhook/gateway events; never stores raw PAN/CVV card data.
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->string('event_type', 100);
            $table->string('provider_event_id', 160)->unique();
            $table->decimal('amount', 12, 2);
            $table->string('status', 60);
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['payment_id', 'event_type']);
        });

        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('carrier_name', 100);
            $table->string('tracking_number', 120)->nullable()->index();
            $table->string('tracking_url', 255)->nullable();
            $table->enum('status', ['pending', 'packed', 'in_transit', 'out_for_delivery', 'delivered'])
                ->default('pending')
                ->index();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('shipping_methods');
        Schema::dropIfExists('shipping_addresses');
    }
};
