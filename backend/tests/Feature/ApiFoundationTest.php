<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * Verifies Step 5 Laravel backend foundation:
 * - FormRequest validation & string sanitization
 * - Repository DI & public/private setting boundaries
 * - Consistent JSON exception handling (403, 404, 405, 422, 429, 500)
 * - CORS headers & RBAC policy authorization
 */
class ApiFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_accepts_and_sanitizes_valid_payload(): void
    {
        $response = $this->postJson('/api/v1/diagnostics/validate', [
            'service_name' => '  ApexTrail Frontend  ',
            'contact_email' => '  support@apextrail.example  ',
            'notes' => '  Checking sanitization  ',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'service_name' => 'ApexTrail Frontend',
                    'contact_email' => 'support@apextrail.example',
                    'notes' => 'Checking sanitization',
                ],
                'errors' => null,
            ]);
    }

    public function test_validation_returns_consistent_422_json_envelope_on_invalid_input(): void
    {
        $response = $this->postJson('/api/v1/diagnostics/validate', [
            'service_name' => 'A',
            'contact_email' => 'not-an-email',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'The given data was invalid.',
                'data' => null,
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data',
                'errors' => ['service_name', 'contact_email'],
                'meta',
            ]);
    }

    public function test_public_settings_repository_excludes_private_settings(): void
    {
        StoreSetting::query()->create([
            'group' => 'storefront',
            'key' => 'public_banner',
            'value' => ['text' => 'Public Test'],
            'is_public' => true,
        ]);

        StoreSetting::query()->create([
            'group' => 'secrets',
            'key' => 'internal_webhook_note',
            'value' => ['secret' => 'do-not-expose'],
            'is_public' => false,
        ]);

        $response = $this->getJson('/api/v1/diagnostics/settings');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'public_banner' => ['text' => 'Public Test'],
                ],
            ]);

        $this->assertArrayNotHasKey('internal_webhook_note', $response->json('data'));
    }

    public function test_nonexistent_api_route_returns_consistent_404_json(): void
    {
        $response = $this->getJson('/api/v1/does-not-exist');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'The requested resource could not be found.',
                'data' => null,
                'errors' => null,
            ]);
    }

    public function test_unsupported_http_method_returns_consistent_405_json(): void
    {
        $response = $this->deleteJson('/api/v1/health');

        $response->assertStatus(405)
            ->assertJson([
                'success' => false,
                'message' => 'The HTTP method is not supported for this endpoint.',
                'data' => null,
            ]);
    }

    public function test_unhandled_server_exception_hides_internal_details_when_debug_is_false(): void
    {
        config(['app.debug' => false]);

        Route::get('/api/v1/_test-boom', static function (): void {
            throw new RuntimeException('DB_PASSWORD=super_secret_internal_detail');
        });

        $response = $this->getJson('/api/v1/_test-boom');

        $response->assertStatus(500)
            ->assertJson([
                'success' => false,
                'message' => 'An unexpected server error occurred.',
                'data' => null,
            ]);

        $this->assertStringNotContainsString('super_secret_internal_detail', $response->getContent());
    }

    public function test_rate_limiter_returns_429_json_when_strict_threshold_is_exceeded(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/diagnostics/validate', [
                'service_name' => 'RateCheck',
                'contact_email' => 'rate@apextrail.example',
            ])->assertStatus(200);
        }

        $blocked = $this->postJson('/api/v1/diagnostics/validate', [
            'service_name' => 'RateCheck',
            'contact_email' => 'rate@apextrail.example',
        ]);

        $blocked->assertStatus(429)
            ->assertJson([
                'success' => false,
                'message' => 'Too many requests. Please wait before trying again.',
                'data' => null,
            ]);
    }

    public function test_rbac_policies_authorize_super_admin_and_deny_customer(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'dev-admin@apextrail.example')->firstOrFail();
        $customer = User::query()->where('email', 'dev-rider@apextrail.example')->firstOrFail();

        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', StoreSetting::class));
        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', AuditLog::class));

        $this->assertFalse(Gate::forUser($customer)->allows('viewAny', StoreSetting::class));
        $this->assertFalse(Gate::forUser($customer)->allows('viewAny', AuditLog::class));
    }

    public function test_unauthorized_route_access_returns_consistent_403_json(): void
    {
        $this->seed();
        $customer = User::query()->where('email', 'dev-rider@apextrail.example')->firstOrFail();

        Route::middleware('api')->get('/api/v1/_test-admin-only', static function () {
            Gate::authorize('viewAny', StoreSetting::class);

            return response()->json(['ok' => true]);
        });

        $response = $this->actingAs($customer)->getJson('/api/v1/_test-admin-only');

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'You are not authorized to perform this action.',
                'data' => null,
            ]);
    }

    public function test_cors_headers_allow_configured_frontend_origin_with_credentials(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'http://localhost:3000',
        ])->getJson('/api/v1/health');

        $response->assertStatus(200)
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000')
            ->assertHeader('Access-Control-Allow-Credentials', 'true');
    }
}
