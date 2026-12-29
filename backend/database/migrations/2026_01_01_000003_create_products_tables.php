<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates `products`, `product_variants`, `product_images`, and `product_compatibilities`.
 * Separating buyable SKUs into `product_variants` allows a single vehicle or gear
 * listing to track independent stock, weight, and pricing per color/size/spec.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            // Restrict deleting a category while products still reference it.
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->string('name', 180);
            $table->string('slug', 200)->unique();
            $table->string('sku', 80)->unique();
            $table->enum('product_type', ['vehicle', 'spare_part', 'gear', 'gift_card'])->default('vehicle')->index();
            $table->enum('condition', ['new', 'warehouse_deal', 'refurbished'])->default('new')->index();
            $table->string('condition_notes', 500)->nullable();
            $table->string('short_description', 500)->nullable();
            $table->longText('description')->nullable();
            // Structured technical specifications (engine cc, motor watts, brakes, dimensions).
            $table->json('specifications')->nullable();
            // Rider body measurement & safety guidance (seat height, leg reach, max rider weight).
            $table->json('suitability_notes')->nullable();
            $table->boolean('assembly_required')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_best_seller')->default(false);
            $table->enum('status', ['draft', 'active', 'archived'])->default('draft');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'category_id']);
            $table->index(['status', 'brand_id']);
            $table->index(['status', 'is_featured']);
            $table->index(['status', 'is_best_seller']);

            // FULLTEXT index is supported natively on MySQL 8 / MariaDB for fast keyword search.
            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $table->fullText(['name', 'short_description']);
            }
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('sku', 80)->unique();
            $table->string('name', 140);
            // Variant attributes such as color, helmet size, or battery voltage.
            $table->json('attributes')->nullable();
            $table->decimal('weight_kg', 8, 2)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['product_id', 'is_active', 'is_default']);
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('path', 255);
            $table->string('alt_text', 180)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->index(['product_id', 'is_primary', 'sort_order']);
        });

        // Many-to-many compatibility table linking vehicles to fitting spare parts.
        Schema::create('product_compatibilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('part_product_id')->constrained('products')->cascadeOnDelete();
            $table->string('fitment_notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['vehicle_product_id', 'part_product_id'], 'uniq_vehicle_part_fitment');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_compatibilities');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
    }
};
