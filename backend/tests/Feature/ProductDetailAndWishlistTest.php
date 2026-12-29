<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Verifies Step 11 Product Detail Page backend endpoints:
 * - Lookup by unique slug OR numeric ID
 * - Category ancestors breadcrumb projection
 * - Related active products endpoint
 * - Authenticated customer wishlist toggle/list/remove
 */
class ProductDetailAndWishlistTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_product_can_be_loaded_by_slug_or_numeric_id_and_includes_ancestors(): void
    {
        $padPart = Product::query()->where('slug', 'torqueline-sintered-brake-pads')->firstOrFail();

        $bySlug = $this->getJson("/api/v1/products/{$padPart->slug}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $padPart->id)
            ->assertJsonPath('data.category_ancestors.0.slug', 'spare-parts')
            ->assertJsonPath('data.category_ancestors.1.slug', 'spare-parts-brakes')
            ->assertJsonPath('data.category_ancestors.2.slug', 'spare-parts-brake-pads');

        $byId = $this->getJson("/api/v1/products/{$padPart->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.slug', $padPart->slug);

        $this->assertSame($bySlug->json('data.id'), $byId->json('data.id'));

        // Inactive/archived products must return 404 even by numeric ID.
        $padPart->update(['status' => 'archived']);
        $this->getJson("/api/v1/products/{$padPart->id}")->assertStatus(404);
    }

    public function test_related_products_endpoint_excludes_current_product_and_returns_active_items(): void
    {
        $pitBike = Product::query()->where('slug', 'apextrail-rf-125-pit-bike')->firstOrFail();

        $response = $this->getJson("/api/v1/products/{$pitBike->slug}/related")
            ->assertStatus(200);

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertNotEmpty($ids);
        $this->assertNotContains($pitBike->id, $ids);
    }

    public function test_authenticated_customer_can_toggle_list_and_remove_wishlist_items(): void
    {
        $this->postJson('/api/v1/account/wishlist/toggle', ['product_id' => 1])->assertStatus(401);

        $customer = User::query()->where('email', 'dev-rider@apextrail.example')->firstOrFail();
        $token = $customer->createToken('wishlist-test')->plainTextToken;

        $quad = Product::query()->where('slug', 'torqueline-1000w-electric-mini-quad')->firstOrFail();

        $this->withToken($token)
            ->postJson('/api/v1/account/wishlist/toggle', ['product_id' => $quad->id])
            ->assertStatus(200)
            ->assertJsonPath('data.wishlisted', true);

        $list = $this->withToken($token)
            ->getJson('/api/v1/account/wishlist')
            ->assertStatus(200);

        $this->assertContains($quad->id, collect($list->json('data'))->pluck('id')->all());

        $this->withToken($token)
            ->deleteJson("/api/v1/account/wishlist/{$quad->id}")
            ->assertStatus(200);
    }
}
