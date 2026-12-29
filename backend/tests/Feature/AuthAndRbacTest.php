<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Verifies Step 6 authentication & authorization requirements:
 * - Customer registration (with server-enforced `customer` role)
 * - Customer & admin login (both token mode and Sanctum SPA cookie mode)
 * - Failed login, inactive user blocking, and brute-force rate limiting
 * - Logout & token/session invalidation
 * - Password reset flow (without email enumeration)
 * - RBAC separation across Super Admin, Store Admin, Inventory Manager, Order Manager, and Customer
 */
class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_customer_registration_creates_hashed_account_and_ignores_spoofed_role(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => '  Jamie Rider  ',
            'email' => 'Jamie.Rider@Example.com',
            'phone' => '07700 900555',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            // Attempted privilege escalation from frontend payload must be ignored.
            'role' => 'super_admin',
            'roles' => ['super_admin'],
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'name' => 'Jamie Rider',
                        'email' => 'jamie.rider@example.com',
                        'roles' => ['customer'],
                        'is_admin' => false,
                    ],
                ],
            ]);

        $user = User::query()->where('email', 'jamie.rider@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('StrongPass123', $user->password));
        $this->assertFalse($user->isAdmin());
        $this->assertTrue($user->hasRole('customer'));
    }

    public function test_customer_can_login_and_logout_with_sanctum_token(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'dev-rider@apextrail.example',
            'password' => 'DevRiderPass!2026',
        ]);

        $login->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'auth_mode' => 'token',
                    'user' => [
                        'email' => 'dev-rider@apextrail.example',
                        'roles' => ['customer'],
                        'is_admin' => false,
                    ],
                ],
            ]);

        $token = $login->json('data.token');
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.email', 'dev-rider@apextrail.example');

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertStatus(200);

        // Reset cached auth guard user in test container to confirm DB token revocation.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    public function test_stateful_spa_cookie_login_works_for_frontend_origin(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'http://localhost:3000',
            'Referer' => 'http://localhost:3000/login',
        ])->postJson('/api/v1/auth/login', [
            'email' => 'dev-rider@apextrail.example',
            'password' => 'DevRiderPass!2026',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'auth_mode' => 'cookie',
                    'token' => null,
                ],
            ]);

        $this->assertAuthenticated('web');
    }

    public function test_failed_login_returns_401_and_locks_out_after_five_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'dev-rider@apextrail.example',
                'password' => 'WrongPassword999',
            ])->assertStatus(401)
                ->assertJson([
                    'success' => false,
                    'message' => 'Invalid email or password.',
                ]);
        }

        // 6th attempt triggers AuthService brute-force lockout (429).
        $this->postJson('/api/v1/auth/login', [
            'email' => 'dev-rider@apextrail.example',
            'password' => 'DevRiderPass!2026',
        ])->assertStatus(429);
    }

    public function test_inactive_user_cannot_login_or_access_protected_routes(): void
    {
        $customer = User::query()->where('email', 'dev-rider@apextrail.example')->firstOrFail();
        $token = $customer->createToken('test-device')->plainTextToken;

        $customer->forceFill(['is_active' => false])->save();

        // Login blocked
        $this->postJson('/api/v1/auth/login', [
            'email' => 'dev-rider@apextrail.example',
            'password' => 'DevRiderPass!2026',
        ])->assertStatus(403);

        // Existing token also blocked by EnsureAccountIsActive middleware
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(403);
    }

    public function test_password_reset_flow_updates_password_and_invalidates_old_credentials(): void
    {
        Notification::fake();

        // Non-existent email returns identical 200 message (prevents email enumeration).
        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'nobody@apextrail.example',
        ])->assertStatus(200);
        Notification::assertNothingSent();

        // Existing customer receives reset notification pointing to Next.js frontend.
        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'dev-rider@apextrail.example',
        ])->assertStatus(200);

        $customer = User::query()->where('email', 'dev-rider@apextrail.example')->firstOrFail();
        Notification::assertSentTo($customer, ResetPassword::class);

        $token = Password::broker()->createToken($customer);

        // Invalid token is rejected with 422.
        $this->postJson('/api/v1/auth/reset-password', [
            'token' => 'invalid-reset-token',
            'email' => 'dev-rider@apextrail.example',
            'password' => 'NewStrongPass456',
            'password_confirmation' => 'NewStrongPass456',
        ])->assertStatus(422);

        // Valid token updates password.
        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => 'dev-rider@apextrail.example',
            'password' => 'NewStrongPass456',
            'password_confirmation' => 'NewStrongPass456',
        ])->assertStatus(200);

        // Old password fails, new password succeeds.
        $this->postJson('/api/v1/auth/login', [
            'email' => 'dev-rider@apextrail.example',
            'password' => 'DevRiderPass!2026',
        ])->assertStatus(401);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'dev-rider@apextrail.example',
            'password' => 'NewStrongPass456',
        ])->assertStatus(200);
    }

    public function test_unauthenticated_and_customer_requests_cannot_access_admin_endpoints(): void
    {
        // Guest -> 401
        $this->getJson('/api/v1/auth/me')->assertStatus(401);
        $this->getJson('/api/v1/admin/dashboard/summary')->assertStatus(401);

        // Customer rejected at dedicated admin login endpoint -> 403
        $this->postJson('/api/v1/admin/auth/login', [
            'email' => 'dev-rider@apextrail.example',
            'password' => 'DevRiderPass!2026',
        ])->assertStatus(403);

        // Authenticated customer blocked from every admin route -> 403
        $customer = User::query()->where('email', 'dev-rider@apextrail.example')->firstOrFail();
        $token = $customer->createToken('customer-token')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/admin/dashboard/summary')->assertStatus(403);
        $this->withToken($token)->getJson('/api/v1/admin/settings')->assertStatus(403);
        $this->withToken($token)->getJson('/api/v1/admin/audit-logs')->assertStatus(403);
        $this->withToken($token)->getJson('/api/v1/admin/roles')->assertStatus(403);
        $this->withToken($token)->getJson('/api/v1/admin/inventory/check')->assertStatus(403);
        $this->withToken($token)->getJson('/api/v1/admin/orders/check')->assertStatus(403);
    }

    public function test_role_based_least_privilege_across_all_admin_roles(): void
    {
        $inventoryUser = $this->createUserWithRole('inv-mgr@apextrail.example', 'inventory_manager');
        $orderUser = $this->createUserWithRole('ord-mgr@apextrail.example', 'order_manager');
        $storeAdmin = $this->createUserWithRole('store-adm@apextrail.example', 'store_admin');
        $superAdmin = User::query()->where('email', 'dev-admin@apextrail.example')->firstOrFail();

        // Inventory Manager: can access inventory, denied orders & role management
        $invToken = $inventoryUser->createToken('inv')->plainTextToken;
        $this->asToken($invToken)->getJson('/api/v1/admin/inventory/check')->assertStatus(200);
        $this->asToken($invToken)->getJson('/api/v1/admin/orders/check')->assertStatus(403);
        $this->asToken($invToken)->getJson('/api/v1/admin/roles')->assertStatus(403);

        // Order Manager: can access orders, denied inventory & role management
        $ordToken = $orderUser->createToken('ord')->plainTextToken;
        $this->asToken($ordToken)->getJson('/api/v1/admin/orders/check')->assertStatus(200);
        $this->asToken($ordToken)->getJson('/api/v1/admin/inventory/check')->assertStatus(403);
        $this->asToken($ordToken)->getJson('/api/v1/admin/roles')->assertStatus(403);

        // Store Admin: can access settings & audit logs, denied role management
        $storeToken = $storeAdmin->createToken('store')->plainTextToken;
        $this->asToken($storeToken)->getJson('/api/v1/admin/settings')->assertStatus(200);
        $this->asToken($storeToken)->getJson('/api/v1/admin/audit-logs')->assertStatus(200);
        $this->asToken($storeToken)->getJson('/api/v1/admin/roles')->assertStatus(403);

        // Super Admin: can login via admin portal and manage roles
        $adminLogin = $this->postJson('/api/v1/admin/auth/login', [
            'email' => $superAdmin->email,
            'password' => 'DevAdminPass!2026',
        ])->assertStatus(200);

        $superToken = $adminLogin->json('data.token');
        $this->asToken($superToken)->getJson('/api/v1/admin/roles')->assertStatus(200);
    }

    /**
     * Resets cached auth guards between requests in the same test method so each
     * Sanctum Bearer token resolves independently as in separate HTTP requests.
     */
    private function asToken(string $token): self
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    private function createUserWithRole(string $email, string $roleSlug): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        $user = User::query()->create([
            'name' => 'Staff '.$roleSlug,
            'email' => $email,
            'password' => Hash::make('StaffPass!2026'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
