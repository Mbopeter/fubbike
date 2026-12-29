<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Verifies production launch features:
 * - Newsletter subscription validation and idempotent storage
 * - Product review listing and authenticated customer review posting
 * - Clean non-demo ProductionSeeder without hardcoded demo accounts
 */
class ProductionLaunchFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_newsletter_subscription_validates_and_persists_idempotently(): void
    {
        $this->postJson('/api/v1/newsletter/subscribe', [
            'email' => 'not-an-email',
        ])->assertStatus(422);

        $this->postJson('/api/v1/newsletter/subscribe', [
            'email' => '  RIDER@ApexTrail.co.uk ',
            'source' => 'footer',
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.email', 'rider@apextrail.co.uk')
            ->assertJsonPath('data.status', 'subscribed');

        // Re-subscribing updates idempotently without duplicate rows
        $this->postJson('/api/v1/newsletter/subscribe', [
            'email' => 'rider@apextrail.co.uk',
        ])->assertStatus(201);

        $this->assertDatabaseCount('newsletter_subscribers', 1);
    }

    public function test_authenticated_customer_can_submit_and_view_product_reviews(): void
    {
        $this->seed();

        $product = Product::query()->where('slug', 'apextrail-rf-125-pit-bike')->firstOrFail();
        $customer = User::query()->where('email', 'dev-rider@apextrail.example')->firstOrFail();

        // Unauthenticated submission rejected
        $this->postJson("/api/v1/products/{$product->slug}/reviews", [
            'rating' => 5,
            'title' => 'Unauthorized attempt',
            'body' => 'Should be rejected.',
        ])->assertStatus(401);

        Sanctum::actingAs($customer);

        $this->postJson("/api/v1/products/{$product->slug}/reviews", [
            'rating' => 5,
            'title' => 'Super reliable trail machine',
            'body' => 'Crisp throttle response and easy maintenance right out of the crate.',
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.rating', 5)
            ->assertJsonPath('data.author_name', $customer->name);

        $list = $this->getJson("/api/v1/products/{$product->slug}/reviews")
            ->assertStatus(200);

        $this->assertGreaterThanOrEqual(1, $list->json('data.review_count'));
        $this->assertNotNull($list->json('data.average_rating'));
    }

    public function test_production_seeder_contains_zero_demo_users_or_demo_text(): void
    {
        $this->seed(ProductionSeeder::class);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseHas('roles', ['slug' => 'super_admin']);
        $this->assertDatabaseHas('shipping_methods', ['code' => 'uk-standard-parcel']);

        $setting = StoreSetting::query()->where('key', 'announcement_bar')->firstOrFail();
        $this->assertStringNotContainsStringIgnoringCase('demo', json_encode($setting->value));
    }
}
