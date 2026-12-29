<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Centralizes authentication, registration, brute-force rate limiting,
 * session/token lifecycle, and password reset workflows.
 */
class AuthService
{
    private const MAX_LOGIN_ATTEMPTS = 5;

    private const LOCKOUT_DECAY_SECONDS = 60;

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Registers a new customer account inside a transaction, always assigning
     * the `customer` role from the database regardless of any client input.
     *
     * @param  array{name: string, email: string, phone?: string|null, password: string}  $payload
     * @return array{user: User, token: string|null}
     */
    public function registerCustomer(array $payload, Request $request): array
    {
        $user = DB::transaction(function () use ($payload): User {
            $customerRole = Role::query()->firstOrCreate(
                ['slug' => 'customer'],
                ['name' => 'Customer', 'description' => 'Standard storefront shopper']
            );

            $user = User::query()->create([
                'name' => $payload['name'],
                'email' => $payload['email'],
                'phone' => $payload['phone'] ?? null,
                // Model cast `'password' => 'hashed'` hashes with bcrypt/argon safely,
                // and Hash::make guarantees hashing even if raw query events change.
                'password' => Hash::make($payload['password']),
                'is_active' => true,
            ]);

            // Server-enforced least privilege: self-registration can only assign `customer`.
            $user->roles()->sync([$customerRole->id]);

            return $user;
        });

        $this->auditLogService->record(
            action: 'auth.registered',
            auditableType: User::class,
            auditableId: $user->id,
            actor: $user,
            newValues: ['email' => $user->email, 'role' => 'customer'],
            request: $request
        );

        $token = $this->establishSessionOrToken($user, false, 'web-registration', $request);

        return ['user' => $user->fresh('roles.permissions'), 'token' => $token];
    }

    /**
     * Authenticates a customer or staff account with brute-force throttling,
     * active-account verification, and optional admin-portal RBAC enforcement.
     *
     * @param  array{email: string, password: string, remember?: bool, device_name?: string}  $credentials
     * @return array{user: User, token: string|null}
     *
     * @throws ThrottleRequestsException|AuthenticationException|AccessDeniedHttpException
     */
    public function login(array $credentials, Request $request, bool $requireAdmin = false): array
    {
        $throttleKey = $this->throttleKey($credentials['email'], (string) $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            Log::channel('security')->warning('Login brute-force throttle triggered.', [
                'email' => $credentials['email'],
                'ip' => $request->ip(),
                'retry_after_seconds' => $seconds,
                'admin_portal' => $requireAdmin,
            ]);

            throw new ThrottleRequestsException('Too many login attempts. Please try again later.');
        }

        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_DECAY_SECONDS);

            Log::channel('security')->warning('Failed login attempt.', [
                'email' => $credentials['email'],
                'ip' => $request->ip(),
                'admin_portal' => $requireAdmin,
            ]);

            // Generic message prevents account enumeration.
            throw new AuthenticationException('Invalid email or password.');
        }

        if (! $user->is_active) {
            Log::channel('security')->warning('Disabled account login attempt blocked.', [
                'user_id' => $user->id,
                'ip' => $request->ip(),
            ]);

            throw new AccessDeniedHttpException('Your account is inactive. Please contact support.');
        }

        // Enforce server-side RBAC for admin portal logins; customers are strictly denied.
        if ($requireAdmin && ! $user->isAdmin()) {
            Log::channel('security')->warning('Customer attempted administrator portal login.', [
                'user_id' => $user->id,
                'ip' => $request->ip(),
            ]);

            $this->auditLogService->record(
                action: 'auth.admin_login_denied',
                auditableType: User::class,
                auditableId: $user->id,
                actor: $user,
                request: $request
            );

            throw new AccessDeniedHttpException('Administrator access is required for this portal.');
        }

        RateLimiter::clear($throttleKey);

        $user->forceFill(['last_login_at' => now()])->save();

        $token = $this->establishSessionOrToken(
            user: $user,
            remember: (bool) ($credentials['remember'] ?? false),
            deviceName: (string) ($credentials['device_name'] ?? 'api-client'),
            request: $request
        );

        $this->auditLogService->record(
            action: $requireAdmin ? 'auth.admin_login' : 'auth.login',
            auditableType: User::class,
            auditableId: $user->id,
            actor: $user,
            request: $request
        );

        return ['user' => $user->fresh('roles.permissions'), 'token' => $token];
    }

    /**
     * Logs out the current user by revoking their active Sanctum token (if token auth)
     * and invalidating the stateful session cookie + CSRF token (if SPA session auth).
     */
    public function logout(Request $request): void
    {
        $user = $request->user();

        if ($user) {
            $token = method_exists($user, 'currentAccessToken') ? $user->currentAccessToken() : null;
            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            }

            $this->auditLogService->record(
                action: 'auth.logout',
                auditableType: User::class,
                auditableId: $user->id,
                actor: $user,
                request: $request
            );
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    /**
     * Sends a password reset link without leaking whether the email is registered.
     */
    public function sendPasswordResetLink(string $email, Request $request): void
    {
        $status = Password::broker()->sendResetLink(['email' => $email]);

        Log::channel('security')->info('Password reset requested.', [
            'email' => $email,
            'broker_status' => $status,
            'ip' => $request->ip(),
        ]);
    }

    /**
     * Completes a password reset using a valid token, revokes existing API tokens,
     * and records an audit event.
     *
     * @param  array{token: string, email: string, password: string}  $payload
     *
     * @throws ValidationException
     */
    public function resetPassword(array $payload, Request $request): void
    {
        $status = Password::broker()->reset(
            $payload,
            function (User $user, string $password) use ($request): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                // Revoke all previously issued Sanctum access tokens after password reset.
                $user->tokens()->delete();

                event(new PasswordReset($user));

                $this->auditLogService->record(
                    action: 'auth.password_reset',
                    auditableType: User::class,
                    auditableId: $user->id,
                    actor: $user,
                    request: $request
                );
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'token' => [__($status)],
            ]);
        }
    }

    /**
     * Uses HTTP-only Sanctum session cookies when called from a stateful SPA origin,
     * or issues a Sanctum Bearer token for stateless API clients.
     */
    private function establishSessionOrToken(User $user, bool $remember, string $deviceName, Request $request): ?string
    {
        if ($request->hasSession()) {
            Auth::guard('web')->login($user, $remember);
            // Regenerate session ID to prevent session-fixation attacks.
            $request->session()->regenerate();

            return null;
        }

        return $user->createToken($deviceName)->plainTextToken;
    }

    private function throttleKey(string $email, string $ip): string
    {
        return Str::transliterate(mb_strtolower($email).'|'.$ip);
    }
}
