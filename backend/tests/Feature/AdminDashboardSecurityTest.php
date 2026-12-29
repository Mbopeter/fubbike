<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Comprehensive Step 14 Security & Least-Privilege Verification Suite:
 * - Admin authentication enforcement & brute-force protection
 * - Least-privilege authorization across all Step 14 admin modules
 * - SQL injection neutralization on search/filter/sort inputs
 * - XSS / Content-Type safety on JSON APIs
 * - CSRF enforcement on stateful SPA origins
 * - API rate limiting
 * - Malicious file upload rejection
 * - Sensitive credential/setting/hash non-exposure
 */
class AdminDashboardSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_authentication_rejects_customer_on_admin_login_and_inactive_staff(): void
    {
        $this->postJson('/api/v1/admin/auth/login', [
            'email' => 'dev-rider@apextrail.example',
            'password' => 'DevRiderPass!2026',
        ])->assertStatus(403);

        $admin = User::query()->where('email', 'dev-admin@apextrail.example')->firstOrFail();
        $admin->update(['is_active' => false]);

        $this->postJson('/api/v1/admin/auth/login', [
            'email' => 'dev-admin@apextrail.example',
            'password' => 'DevAdminPass!2026',
        ])->assertStatus(403);
    }

    public function test_least_privilege_authorization_across_admin_dashboard_endpoints(): void
    {
        $this->getJson('/api/v1/admin/reports/sales')->assertStatus(401);
        $this->getJson('/api/v1/admin/customers')->assertStatus(401);
        $this->getJson('/api/v1/admin/discounts')->assertStatus(401);
        $this->getJson('/api/v1/admin/coupons')->assertStatus(401);
        $this->getJson('/api/v1/admin/staff')->assertStatus(401);
        $this->putJson('/api/v1/admin/settings', [])->assertStatus(401);

        $customer = User::query()->where('email', 'dev-rider@apextrail.example')->firstOrFail();
        Sanctum::actingAs($customer);
        $this->getJson('/api/v1/admin/reports/sales')->assertStatus(403);
        $this->getJson('/api/v1/admin/customers')->assertStatus(403);
        $this->getJson('/api/v1/admin/discounts')->assertStatus(403);
        $this->getJson('/api/v1/admin/coupons')->assertStatus(403);
        $this->getJson('/api/v1/admin/staff')->assertStatus(403);

        $invUser = User::factory()->create(['password' => Hash::make('StaffPass!2026'), 'is_active' => true]);
        $invRole = Role::query()->where('slug', 'inventory_manager')->firstOrFail();
        $invUser->roles()->sync([$invRole->id]);
        Sanctum::actingAs($invUser);

        $this->getJson('/api/v1/admin/inventory')->assertStatus(200);
        $this->getJson('/api/v1/admin/reports/sales')->assertStatus(403);
        $this->getJson('/api/v1/admin/customers')->assertStatus(403);
        $this->getJson('/api/v1/admin/discounts')->assertStatus(403);
        $this->getJson('/api/v1/admin/roles')->assertStatus(403);

        $storeUser = User::factory()->create(['password' => Hash::make('StaffPass!2026'), 'is_active' => true]);
        $storeRole = Role::query()->where('slug', 'store_admin')->firstOrFail();
        $storeUser->roles()->sync([$storeRole->id]);
        Sanctum::actingAs($storeUser);

        $this->getJson('/api/v1/admin/reports/sales')->assertStatus(200);
        $this->getJson('/api/v1/admin/customers')->assertStatus(200);
        $this->getJson('/api/v1/admin/discounts')->assertStatus(200);
        $this->getJson('/api/v1/admin/coupons')->assertStatus(200);
        $this->getJson('/api/v1/admin/settings')->assertStatus(200);
        $this->getJson('/api/v1/admin/roles')->assertStatus(403);
        $this->getJson('/api/v1/admin/staff')->assertStatus(403);

        $superAdmin = User::query()->where('email', 'dev-admin@apextrail.example')->firstOrFail();
        Sanctum::actingAs($superAdmin);
        $this->getJson('/api/v1/admin/roles')->assertStatus(200);
        $this->getJson('/api/v1/admin/staff')->assertStatus(200);
    }

    public function test_sql_injection_payloads_are_safely_parameterized_or_rejected(): void
    {
        $admin = User::query()->where('email', 'dev-admin@apextrail.example')->firstOrFail();
        Sanctum::actingAs($admin);

        $sqliPayload = "' OR 1=1 --";

        $this->getJson('/api/v1/products?sort='.urlencode('id; DROP TABLE users;--'))
            ->assertStatus(422);

        $this->getJson('/api/v1/products?q='.urlencode($sqliPayload))
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/v1/admin/customers?search='.urlencode($sqliPayload))
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/v1/admin/orders?search='.urlencode($sqliPayload))
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/v1/admin/audit-logs?action='.urlencode($sqliPayload))
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }

    public function test_xss_payloads_are_never_executed_as_html_and_headers_remain_json(): void
    {
        $admin = User::query()->where('email', 'dev-admin@apextrail.example')->firstOrFail();
        Sanctum::actingAs($admin);

        $xss = '<script>alert("xss")</script>';
        $res = $this->postJson('/api/v1/admin/coupons', [
            'code' => 'XSSCHECK1',
            'description' => $xss,
            'type' => 'percentage',
            'value' => 10,
        ])->assertStatus(201);

        $this->assertStringContainsString('application/json', (string) $res->headers->get('Content-Type'));
        $this->assertStringNotContainsString('<script>alert("xss")</script>', $res->getContent());
    }

    public function test_csrf_is_enforced_on_stateful_spa_origins_when_xsrf_token_is_missing(): void
    {
        $request = Request::create('/api/v1/cart/items', 'POST', [
            'product_variant_id' => 1,
            'quantity' => 1,
        ], [], [], [
            'HTTP_ORIGIN' => 'http://localhost:3000',
            'HTTP_REFERER' => 'http://localhost:3000/cart',
            'HTTP_ACCEPT' => 'application/json',
        ]);

        // 1. Sanctum recognizes the frontend origin as stateful (activating session + CSRF)
        $this->assertTrue(EnsureFrontendRequestsAreStateful::fromFrontend($request));

        // 2. Verify ValidateCsrfToken rejects missing X-XSRF-TOKEN with TokenMismatchException (HTTP 419)
        $middleware = new class(app(), app('encrypter')) extends ValidateCsrfToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        };

        $session = app('session')->driver();
        $session->start();
        $request->setLaravelSession($session);

        $this->expectException(TokenMismatchException::class);
        $middleware->handle($request, static fn () => response()->json(['ok' => true]));
    }

    public function test_api_rate_limiting_blocks_excessive_auth_requests(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
                ->postJson('/api/v1/admin/auth/login', [
                    'email' => 'nobody@example.com',
                    'password' => 'wrong',
                ]);
        }

        $blocked = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
            ->postJson('/api/v1/admin/auth/login', [
                'email' => 'nobody@example.com',
                'password' => 'wrong',
            ]);

        $blocked->assertStatus(429)->assertJsonPath('success', false);
    }

    public function test_malicious_file_uploads_are_rejected_with_422(): void
    {
        $admin = User::query()->where('email', 'dev-admin@apextrail.example')->firstOrFail();
        $product = Product::query()->firstOrFail();
        Sanctum::actingAs($admin);

        $spoofedJpg = UploadedFile::fake()->createWithContent('spoofed.jpg', 'plain-text-not-a-valid-image-binary');
        $this->post("/api/v1/admin/products/{$product->id}/images", [
            'image' => $spoofedJpg,
        ], ['Accept' => 'application/json'])->assertStatus(422);

        $svg = UploadedFile::fake()->createWithContent('vector.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        $this->post("/api/v1/admin/products/{$product->id}/images", [
            'image' => $svg,
        ], ['Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_sensitive_data_is_never_exposed_in_api_responses(): void
    {
        $admin = User::query()->where('email', 'dev-admin@apextrail.example')->firstOrFail();
        StoreSetting::query()->updateOrCreate(
            ['key' => 'stripe_webhook_secret'],
            ['group' => 'payments', 'value' => 'whsec_super_secret_value', 'is_public' => false]
        );

        $public = $this->getJson('/api/v1/diagnostics/settings')->assertStatus(200);
        $this->assertStringNotContainsString('whsec_super_secret_value', $public->getContent());

        Sanctum::actingAs($admin);
        $settingsRes = $this->getJson('/api/v1/admin/settings')->assertStatus(200);
        $this->assertStringNotContainsString('whsec_super_secret_value', $settingsRes->getContent());
        $this->assertStringContainsString('***REDACTED***', $settingsRes->getContent());

        $customersRes = $this->getJson('/api/v1/admin/customers')->assertStatus(200);
        $this->assertStringNotContainsString('password', $customersRes->getContent());
        $this->assertStringNotContainsString('remember_token', $customersRes->getContent());
    }
}
