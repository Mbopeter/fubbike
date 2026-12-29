<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Verifies Step 7 product, category, brand, variant, pricing, image, compatibility,
 * inventory adjustment, and public catalog filtering/pagination requirements.
 */
class ProductAndCategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_customers_and_order_managers_cannot_modify_products_categories_or_inventory(): void
    {
        $customer = User::query()->where('email', 'dev-rider@apextrail.example')->firstOrFail();
        $customerToken = $customer->createToken('cust')->plainTextToken;

        $category = Category::query()->firstOrFail();
        $variant = ProductVariant::query()->firstOrFail();

        $this->asToken($customerToken)->postJson('/api/v1/admin/products', [])->assertStatus(403);
        $this->asToken($customerToken)->postJson('/api/v1/admin/categories', ['name' => 'Hack', 'type' => 'general'])->assertStatus(403);
        $this->asToken($customerToken)->postJson('/api/v1/admin/brands', ['name' => 'HackBrand'])->assertStatus(403);
        $this->asToken($customerToken)->postJson("/api/v1/admin/inventory/{$variant->id}/adjust", [
            'movement_type' => 'restock',
            'quantity_change' => 5,
            'notes' => 'Unauthorized attempt',
        ])->assertStatus(403);

        // Order Manager also lacks catalog & inventory write permissions.
        $orderRole = Role::query()->where('slug', 'order_manager')->firstOrFail();
        $orderMgr = User::query()->create([
            'name' => 'Order Mgr',
            'email' => 'ord-check@apextrail.example',
            'password' => Hash::make('StaffPass!2026'),
            'is_active' => true,
        ]);
        $orderMgr->roles()->sync([$orderRole->id]);
        $ordToken = $orderMgr->createToken('ord')->plainTextToken;

        $this->asToken($ordToken)->postJson('/api/v1/admin/products', [
            'category_id' => $category->id,
            'name' => 'Blocked Bike',
            'sku' => 'BLK-01',
            'product_type' => 'vehicle',
            'regular_price' => '199.00',
        ])->assertStatus(403);
    }

    public function test_admin_can_create_update_archive_and_delete_product_with_variants_and_pricing(): void
    {
        $adminToken = $this->adminToken();
        $category = Category::query()->where('slug', 'dirt-and-pit-bikes')->firstOrFail();
        $brand = Brand::query()->where('slug', 'apextrail')->firstOrFail();

        // Reject invalid sale price >= regular price
        $this->asToken($adminToken)->postJson('/api/v1/admin/products', [
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'ApexTrail X140 Test Bike',
            'sku' => 'AT-X140',
            'product_type' => 'vehicle',
            'regular_price' => '800.00',
            'sale_price' => '900.00',
        ])->assertStatus(422);

        // Create product with specs, suitability, and 2 variants
        $create = $this->asToken($adminToken)->postJson('/api/v1/admin/products', [
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'ApexTrail X140 Test Bike',
            'sku' => 'AT-X140',
            'product_type' => 'vehicle',
            'condition' => 'new',
            'short_description' => '140cc oil-cooled test pit bike.',
            'specifications' => ['engine' => '140cc', 'cooling' => 'Oil Cooled'],
            'suitability_notes' => ['seat_height_cm' => 81, 'max_weight_kg' => 95],
            'assembly_required' => true,
            'status' => 'active',
            'regular_price' => '899.00',
            'sale_price' => '849.00',
            'variants' => [
                ['sku' => 'AT-X140-BLK', 'name' => 'Stealth Black', 'is_default' => true, 'initial_stock' => 6],
                ['sku' => 'AT-X140-GRN', 'name' => 'Trail Green', 'is_default' => false, 'initial_stock' => 2],
            ],
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('data.name', 'ApexTrail X140 Test Bike')
            ->assertJsonPath('data.price.effective_price', '849.00')
            ->assertJsonPath('data.availability.total_available_quantity', 8)
            ->assertJsonPath('data.availability.status', 'in_stock');

        $productId = $create->json('data.id');
        $slug = $create->json('data.slug');

        // Update product metadata & specs
        $this->asToken($adminToken)->patchJson("/api/v1/admin/products/{$productId}", [
            'name' => 'ApexTrail X140 Pro Edition',
            'specifications' => ['engine' => '140cc', 'cooling' => 'Oil Cooled', 'frame' => 'Chromoly'],
        ])->assertStatus(200)
            ->assertJsonPath('data.name', 'ApexTrail X140 Pro Edition');

        // Update pricing
        $this->asToken($adminToken)->putJson("/api/v1/admin/products/{$productId}/pricing", [
            'regular_price' => '949.00',
            'sale_price' => '799.00',
        ])->assertStatus(200)
            ->assertJsonPath('data.sale_price', '799.00');

        // Add a third variant
        $this->asToken($adminToken)->postJson("/api/v1/admin/products/{$productId}/variants", [
            'sku' => 'AT-X140-RED',
            'name' => 'Crimson Red',
            'initial_stock' => 4,
        ])->assertStatus(201)
            ->assertJsonPath('data.inventory.available_quantity', 4);

        // Public detail returns updated active price & 3 variants
        $this->getJson("/api/v1/products/{$slug}")
            ->assertStatus(200)
            ->assertJsonPath('data.price.effective_price', '799.00');

        // Archiving hides product from public storefront
        $this->asToken($adminToken)->postJson("/api/v1/admin/products/{$productId}/archive")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'archived');

        $this->getJson("/api/v1/products/{$slug}")->assertStatus(404);

        // Soft delete succeeds cleanly
        $this->asToken($adminToken)->deleteJson("/api/v1/admin/products/{$productId}")
            ->assertStatus(200);

        $this->assertSoftDeleted('products', ['id' => $productId]);
    }

    public function test_product_image_upload_validates_file_type_and_deletes_cleanly(): void
    {
        Storage::fake('public');
        $adminToken = $this->adminToken();
        $product = Product::query()->firstOrFail();

        // Reject executable/non-image file
        $badFile = UploadedFile::fake()->create('malicious.php', 10, 'application/x-php');
        $this->asToken($adminToken)->postJson("/api/v1/admin/products/{$product->id}/images", [
            'image' => $badFile,
        ])->assertStatus(422);

        // Upload valid 1x1 PNG image (avoids GD dependency in test subprocess while passing real MIME checks)
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $goodImage = UploadedFile::fake()->createWithContent('pitbike.png', $pngBytes);
        $upload = $this->asToken($adminToken)->post("/api/v1/admin/products/{$product->id}/images", [
            'image' => $goodImage,
            'alt_text' => 'Pit Bike Studio View',
            'is_primary' => 1,
        ], ['Accept' => 'application/json']);

        $upload->assertStatus(201)
            ->assertJsonPath('data.is_primary', true);

        $storedPath = $upload->json('data.path');
        $imageId = $upload->json('data.id');
        Storage::disk('public')->assertExists($storedPath);

        // Delete image removes record and stored file
        $this->asToken($adminToken)->deleteJson("/api/v1/admin/products/{$product->id}/images/{$imageId}")
            ->assertStatus(200);

        Storage::disk('public')->assertMissing($storedPath);
    }

    public function test_nested_category_crud_prevents_cycles_and_protects_assigned_products(): void
    {
        $adminToken = $this->adminToken();
        $spareParts = Category::query()->where('slug', 'spare-parts')->firstOrFail();

        // Create nested subcategory
        $created = $this->asToken($adminToken)->postJson('/api/v1/admin/categories', [
            'parent_id' => $spareParts->id,
            'name' => 'Exhaust Systems',
            'type' => 'spare_part',
            'sort_order' => 10,
        ])->assertStatus(201);

        $exhaustId = $created->json('data.id');

        $mufflers = $this->asToken($adminToken)->postJson('/api/v1/admin/categories', [
            'parent_id' => $exhaustId,
            'name' => 'Mufflers',
            'type' => 'spare_part',
        ])->assertStatus(201);

        $mufflerId = $mufflers->json('data.id');

        // Circular parent assignment (assigning parent to its own child) must fail with 422
        $this->asToken($adminToken)->patchJson("/api/v1/admin/categories/{$exhaustId}", [
            'parent_id' => $mufflerId,
        ])->assertStatus(422);

        // Public tree includes nested Exhaust Systems -> Mufflers
        $tree = $this->getJson('/api/v1/categories?tree=1')->assertStatus(200);
        $this->assertStringContainsString('Exhaust Systems', $tree->getContent());

        // Cannot delete parent category while child exists
        $this->asToken($adminToken)->deleteJson("/api/v1/admin/categories/{$exhaustId}")->assertStatus(422);

        // Delete child then parent succeeds
        $this->asToken($adminToken)->deleteJson("/api/v1/admin/categories/{$mufflerId}")->assertStatus(200);
        $this->asToken($adminToken)->deleteJson("/api/v1/admin/categories/{$exhaustId}")->assertStatus(200);
    }

    public function test_brand_crud_works_for_authorized_admin(): void
    {
        $adminToken = $this->adminToken();

        $brand = $this->asToken($adminToken)->postJson('/api/v1/admin/brands', [
            'name' => 'RidgeRunner',
            'description' => 'Original test off-road brand.',
            'is_featured' => true,
        ])->assertStatus(201);

        $brandId = $brand->json('data.id');

        $this->getJson('/api/v1/brands/ridgerunner')->assertStatus(200);

        $this->asToken($adminToken)->patchJson("/api/v1/admin/brands/{$brandId}", [
            'name' => 'RidgeRunner Pro',
        ])->assertStatus(200)
            ->assertJsonPath('data.name', 'RidgeRunner Pro');

        $this->asToken($adminToken)->deleteJson("/api/v1/admin/brands/{$brandId}")->assertStatus(200);
        $this->assertSoftDeleted('brands', ['id' => $brandId]);
    }

    public function test_inventory_adjustments_record_stock_movements_and_enforce_reserved_floor(): void
    {
        $adminToken = $this->adminToken();
        $variant = ProductVariant::query()->where('sku', 'AT-RF125-ORANGE')->firstOrFail();

        /** @var Inventory $inventory */
        $inventory = $variant->inventory()->firstOrFail();
        $inventory->update(['quantity_on_hand' => 10, 'quantity_reserved' => 4]);

        // Valid restock (+5 -> 15)
        $this->asToken($adminToken)->postJson("/api/v1/admin/inventory/{$variant->id}/adjust", [
            'movement_type' => 'restock',
            'quantity_change' => 5,
            'notes' => 'Supplier pallet received.',
        ])->assertStatus(200)
            ->assertJsonPath('data.quantity_on_hand', 15)
            ->assertJsonPath('data.available_quantity', 11);

        // Attempting to reduce by -12 (leaving 3 < 4 reserved) must fail with 422
        $this->asToken($adminToken)->postJson("/api/v1/admin/inventory/{$variant->id}/adjust", [
            'movement_type' => 'adjustment',
            'quantity_change' => -12,
            'notes' => 'Damaged stock check.',
        ])->assertStatus(422);

        // Movement ledger records the restock with actor
        $this->asToken($adminToken)->getJson("/api/v1/admin/inventory/{$variant->id}/movements")
            ->assertStatus(200)
            ->assertJsonPath('data.0.movement_type', 'restock')
            ->assertJsonPath('data.0.quantity_change', 5)
            ->assertJsonPath('data.0.balance_after', 15);
    }

    public function test_public_catalog_supports_nested_category_filtering_compatibility_sorting_and_pagination(): void
    {
        // Filtering by top-level `spare-parts` includes nested brake pads and air filters
        $spares = $this->getJson('/api/v1/products?category=spare-parts&sort=price_asc&per_page=1')
            ->assertStatus(200)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 2);

        $this->assertCount(1, $spares->json('data'));

        // Compatibility filter finds spare parts fitted for the RF-125 Pit Bike
        $compat = $this->getJson('/api/v1/products?compatible_with=apextrail-rf-125-pit-bike')
            ->assertStatus(200);
        $this->assertGreaterThanOrEqual(2, $compat->json('meta.total'));

        // Keyword search & brand filter
        $this->getJson('/api/v1/products?q=RF-125&brand=apextrail&in_stock=1')
            ->assertStatus(200)
            ->assertJsonPath('data.0.slug', 'apextrail-rf-125-pit-bike');
    }

    private function adminToken(): string
    {
        $admin = User::query()->where('email', 'dev-admin@apextrail.example')->firstOrFail();

        return $admin->createToken('test-admin')->plainTextToken;
    }

    private function asToken(string $token): self
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }
}
