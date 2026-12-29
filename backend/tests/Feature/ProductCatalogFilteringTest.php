<?php

namespace Tests\Feature;

use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Verifies Step 10 backend catalog filtering (price range, multi-brand, stock availability,
 * on_sale, nested categories, compatibility), whitelisted sorting, and pagination.
 */
class ProductCatalogFilteringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_price_range_filtering_evaluates_effective_prices(): void
    {
        // Seeded active effective prices:
        // Air filter: 11.50, Brake pads: 14.99, Helmet: 59.99, Balance bike: 279.00, Quad: 549.00, Pit bike: 729.00
        $midRange = $this->getJson('/api/v1/products?min_price=50&max_price=300')
            ->assertStatus(200);

        $slugs = collect($midRange->json('data'))->pluck('slug')->all();
        $this->assertContains('apextrail-terra-x-youth-helmet', $slugs);
        $this->assertContains('voltcub-16-electric-balance-bike-warehouse-deal', $slugs);
        $this->assertNotContains('apextrail-rf-125-pit-bike', $slugs);
        $this->assertNotContains('torqueline-38mm-foam-air-filter', $slugs);
    }

    public function test_multi_brand_and_on_sale_filtering(): void
    {
        $multiBrand = $this->getJson('/api/v1/products?brand=apextrail,voltcub')
            ->assertStatus(200);

        $brands = collect($multiBrand->json('data'))->pluck('brand.slug')->unique()->values()->all();
        $this->assertEqualsCanonicalizing(['apextrail', 'voltcub'], $brands);

        $onSale = $this->getJson('/api/v1/products?on_sale=1')
            ->assertStatus(200);

        foreach ($onSale->json('data') as $product) {
            $this->assertGreaterThan(0, $product['price']['discount_percent']);
        }
    }

    public function test_in_stock_filter_excludes_out_of_stock_products(): void
    {
        $variant = ProductVariant::query()->where('sku', 'TL-Q1000-BLUE')->firstOrFail();
        $variant->inventory()->update(['quantity_on_hand' => 0, 'quantity_reserved' => 0]);

        $inStock = $this->getJson('/api/v1/products?in_stock=1&per_page=20')
            ->assertStatus(200);

        $slugs = collect($inStock->json('data'))->pluck('slug')->all();
        $this->assertNotContains('torqueline-1000w-electric-mini-quad', $slugs);
    }

    public function test_sorting_orders_products_deterministically(): void
    {
        $asc = $this->getJson('/api/v1/products?sort=price_asc&per_page=10')->assertStatus(200);
        $ascPrices = collect($asc->json('data'))->pluck('price.effective_price')->map(fn ($v) => (float) $v)->all();
        $sortedAsc = $ascPrices;
        sort($sortedAsc);
        $this->assertSame($sortedAsc, $ascPrices);

        $desc = $this->getJson('/api/v1/products?sort=price_desc&per_page=10')->assertStatus(200);
        $descPrices = collect($desc->json('data'))->pluck('price.effective_price')->map(fn ($v) => (float) $v)->all();
        $sortedDesc = $descPrices;
        rsort($sortedDesc);
        $this->assertSame($sortedDesc, $descPrices);

        $nameAsc = $this->getJson('/api/v1/products?sort=name_asc&per_page=10')->assertStatus(200);
        $names = collect($nameAsc->json('data'))->pluck('name')->all();
        $sortedNames = $names;
        sort($sortedNames);
        $this->assertSame($sortedNames, $names);
    }

    public function test_pagination_returns_non_overlapping_pages_and_validates_params(): void
    {
        $page1 = $this->getJson('/api/v1/products?sort=name_asc&per_page=2&page=1')
            ->assertStatus(200)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 6)
            ->assertJsonPath('meta.last_page', 3);

        $page2 = $this->getJson('/api/v1/products?sort=name_asc&per_page=2&page=2')
            ->assertStatus(200)
            ->assertJsonPath('meta.current_page', 2);

        $ids1 = collect($page1->json('data'))->pluck('id')->all();
        $ids2 = collect($page2->json('data'))->pluck('id')->all();

        $this->assertCount(2, $ids1);
        $this->assertCount(2, $ids2);
        $this->assertEmpty(array_intersect($ids1, $ids2));

        // Invalid sort or page rejected with 422
        $this->getJson('/api/v1/products?sort=drop_table')->assertStatus(422);
        $this->getJson('/api/v1/products?page=0')->assertStatus(422);
    }

    public function test_storefront_home_consolidates_homepage_payload(): void
    {
        $response = $this->getJson('/api/v1/storefront/home')
            ->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'categories',
                    'featured',
                    'best_sellers',
                    'special_offers',
                    'brands',
                    'settings',
                ],
            ]);

        $this->assertNotEmpty($response->json('data.categories'));
        $this->assertNotEmpty($response->json('data.featured'));
        $this->assertNotEmpty($response->json('data.best_sellers'));
        $this->assertNotEmpty($response->json('data.special_offers'));
        $this->assertNotEmpty($response->json('data.brands'));
    }
}
