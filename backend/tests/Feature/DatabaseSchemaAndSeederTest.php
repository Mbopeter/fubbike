<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Verifies Step 4 database migrations, foreign key constraints, unique constraints,
 * decimal monetary precision, nested spare-parts hierarchy, and development seeders
 * against a clean database.
 */
class DatabaseSchemaAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_required_tables_exist_after_clean_migration(): void
    {
        $expectedTables = [
            'users',
            'roles',
            'permissions',
            'role_user',
            'permission_role',
            'categories',
            'brands',
            'products',
            'product_variants',
            'product_images',
            'product_compatibilities',
            'inventory',
            'stock_movements',
            'prices',
            'discounts',
            'discount_product',
            'coupons',
            'carts',
            'cart_items',
            'wishlists',
            'shipping_addresses',
            'shipping_methods',
            'orders',
            'order_items',
            'payments',
            'payment_transactions',
            'shipments',
            'reviews',
            'audit_logs',
            'store_settings',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to exist.");
        }
    }

    public function test_seeders_populate_relational_data_and_nested_spare_parts(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'dev-admin@apextrail.example')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->roles->contains('slug', 'super_admin'));

        $superAdminRole = Role::query()->where('slug', 'super_admin')->first();
        $this->assertGreaterThanOrEqual(15, $superAdminRole->permissions()->count());

        // Verify 3-level spare parts nesting: Spare Parts -> Brakes -> Brake Pads
        $brakePads = Category::query()->where('slug', 'spare-parts-brake-pads')->first();
        $this->assertNotNull($brakePads);
        $this->assertSame('spare-parts-brakes', $brakePads->parent?->slug);
        $this->assertSame('spare-parts', $brakePads->parent?->parent?->slug);

        // Verify vehicle-to-spare-parts compatibility relationship
        $pitBike = Product::query()->where('slug', 'apextrail-rf-125-pit-bike')->first();
        $this->assertNotNull($pitBike);
        $this->assertGreaterThanOrEqual(2, $pitBike->compatibleParts()->count());

        // Verify decimal monetary storage and order/payment/shipment graph
        $order = Order::query()->where('order_number', 'AT-2026-00001')->first();
        $this->assertNotNull($order);
        $this->assertSame('696.05', $order->grand_total);
        $this->assertCount(1, $order->items);
        $this->assertCount(1, $order->payments);
        $this->assertCount(1, $order->shipments);
    }

    public function test_foreign_key_and_unique_constraints_enforce_integrity(): void
    {
        $this->seed();

        // Duplicate product slug must be rejected by unique constraint.
        $category = Category::query()->firstOrFail();

        $this->expectException(QueryException::class);
        Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Duplicate Slug Test',
            'slug' => 'apextrail-rf-125-pit-bike',
            'sku' => 'UNIQUE-SKU-999',
            'product_type' => 'vehicle',
            'condition' => 'new',
            'status' => 'active',
        ]);
    }

    public function test_cannot_delete_category_with_assigned_products_due_to_restrict_fk(): void
    {
        $this->seed();

        $dirtBikes = Category::query()->where('slug', 'dirt-and-pit-bikes')->firstOrFail();

        $this->expectException(QueryException::class);
        $dirtBikes->forceDelete();
    }
}
