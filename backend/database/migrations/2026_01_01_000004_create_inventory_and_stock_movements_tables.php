<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates `inventory` (1-to-1 live stock counters per variant) and
 * `stock_movements` (immutable ledger of every stock increment/decrement).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory', function (Blueprint $table) {
            $table->id();
            // Unique FK guarantees one authoritative inventory row per buyable variant.
            $table->foreignId('product_variant_id')->unique()->constrained('product_variants')->cascadeOnDelete();
            $table->unsignedInteger('quantity_on_hand')->default(0);
            // Reserved units during pending_payment checkout prevent overselling.
            $table->unsignedInteger('quantity_reserved')->default(0);
            $table->unsignedInteger('low_stock_threshold')->default(3);
            $table->boolean('allow_preorder')->default(false);
            $table->date('preorder_eta')->nullable();
            $table->string('warehouse_location', 80)->nullable();
            $table->timestamps();

            $table->index(['quantity_on_hand', 'quantity_reserved']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            // Restrict deleting a variant if stock history exists.
            $table->foreignId('product_variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('movement_type', [
                'restock',
                'sale',
                'reservation',
                'release',
                'adjustment',
                'return',
            ])->index();
            // Signed delta (+10 restock, -1 sale) and resulting snapshot balance.
            $table->integer('quantity_change');
            $table->unsignedInteger('balance_after');
            $table->string('reference_type', 80)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['product_variant_id', 'created_at']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('inventory');
    }
};
