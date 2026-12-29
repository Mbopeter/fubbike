<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Role;
use App\Models\StoreSetting;
use App\Policies\AuditLogPolicy;
use App\Policies\BrandPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\InventoryPolicy;
use App\Policies\ProductPolicy;
use App\Policies\RolePolicy;
use App\Policies\StoreSettingPolicy;
use App\Repositories\Contracts\StoreSettingRepositoryInterface;
use App\Repositories\Eloquent\EloquentStoreSettingRepository;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Registers dependency injection bindings, authorization policies,
 * and tiered API rate limiters for `/api/v1/*`.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register application services and repository interface bindings.
     */
    public function register(): void
    {
        $this->app->bind(
            StoreSettingRepositoryInterface::class,
            EloquentStoreSettingRepository::class
        );
    }

    /**
     * Bootstrap authorization policies and rate limiting rules.
     */
    public function boot(): void
    {
        Gate::policy(StoreSetting::class, StoreSettingPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Brand::class, BrandPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Inventory::class, InventoryPolicy::class);

        // Point password-reset emails to the decoupled Next.js frontend route.
        ResetPassword::createUrlUsing(static function (object $notifiable, string $token): string {
            $rawFrontend = rtrim((string) config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000')), '/');
            if ($rawFrontend !== '' && ! str_starts_with($rawFrontend, 'http://') && ! str_starts_with($rawFrontend, 'https://')) {
                $rawFrontend = (! str_contains($rawFrontend, '.') && ! str_starts_with($rawFrontend, 'localhost'))
                    ? 'https://'.$rawFrontend.'.onrender.com'
                    : 'https://'.$rawFrontend;
            }
            $frontendUrl = $rawFrontend !== '' ? $rawFrontend : 'http://localhost:3000';

            return $frontendUrl.'/reset-password?token='.urlencode($token).'&email='.urlencode($notifiable->getEmailForPasswordReset());
        });

        $this->configureRateLimiting();
    }

    /**
     * Defines tiered rate limiters protecting public, diagnostic, and future auth/checkout routes.
     */
    private function configureRateLimiting(): void
    {
        // Standard API quota: allows smooth catalog browsing, filtering, and pagination without false 429s.
        RateLimiter::for('api', static function (Request $request): Limit {
            $perMinute = app()->environment(['local', 'testing']) ? 300 : 120;

            return Limit::perMinute($perMinute)->by($request->user()?->id ?: $request->ip());
        });

        // Health-check quota: higher allowance for monitoring probes.
        RateLimiter::for('health', static function (Request $request): Limit {
            return Limit::perMinute(120)->by($request->ip());
        });

        // Strict quota: 10 requests/min for sensitive validation, auth, and checkout endpoints.
        RateLimiter::for('strict', static function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });

        // Authentication endpoint IP limiter (paired with per-email+IP throttling in AuthService).
        RateLimiter::for('auth', static function (Request $request): Limit {
            return Limit::perMinute(15)->by($request->ip());
        });
    }
}
