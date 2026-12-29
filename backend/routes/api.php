<?php

use App\Http\Controllers\Api\V1\Admin\AdminBrandController;
use App\Http\Controllers\Api\V1\Admin\AdminCategoryController;
use App\Http\Controllers\Api\V1\Admin\AdminCustomerController;
use App\Http\Controllers\Api\V1\Admin\AdminInventoryController;
use App\Http\Controllers\Api\V1\Admin\AdminMarketingController;
use App\Http\Controllers\Api\V1\Admin\AdminOrderController;
use App\Http\Controllers\Api\V1\Admin\AdminProductController;
use App\Http\Controllers\Api\V1\Admin\AdminReportController;
use App\Http\Controllers\Api\V1\Admin\AdminSecurityController;
use App\Http\Controllers\Api\V1\AdminAuthController;
use App\Http\Controllers\Api\V1\AdminFoundationController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BrandController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\CustomerOrderController;
use App\Http\Controllers\Api\V1\DiagnosticsController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\NewsletterController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ProductReviewController;
use App\Http\Controllers\Api\V1\StorefrontController;
use App\Http\Controllers\Api\V1\WebhookController;
use App\Http\Controllers\Api\V1\WishlistController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

/*
|--------------------------------------------------------------------------
| API v1 Routes (`/api/v1/*`)
|--------------------------------------------------------------------------
| Foundation diagnostics, Sanctum authentication, and RBAC-protected admin
| endpoints. Product, cart, payment, and checkout endpoints will be added
| in subsequent development phases.
*/

// Public system health probe
Route::middleware('throttle:health')->group(function (): void {
    Route::get('/health', HealthController::class)->name('api.v1.health');
});

// Foundation diagnostics
Route::middleware('throttle:strict')->group(function (): void {
    Route::post('/diagnostics/validate', [DiagnosticsController::class, 'validatePayload'])
        ->name('api.v1.diagnostics.validate');
});

Route::middleware('throttle:api')->group(function (): void {
    Route::get('/diagnostics/settings', [DiagnosticsController::class, 'publicSettings'])
        ->name('api.v1.diagnostics.settings');

    // Public catalog & consolidated storefront bootstrap endpoints (read-only)
    Route::get('/storefront/home', [StorefrontController::class, 'home'])->name('api.v1.storefront.home');
    Route::get('/categories', [CategoryController::class, 'index'])->name('api.v1.categories.index');
    Route::get('/categories/{slug}', [CategoryController::class, 'show'])->name('api.v1.categories.show');
    Route::get('/brands', [BrandController::class, 'index'])->name('api.v1.brands.index');
    Route::get('/brands/{slug}', [BrandController::class, 'show'])->name('api.v1.brands.show');
    Route::get('/products', [ProductController::class, 'index'])->name('api.v1.products.index');
    Route::get('/products/{identifier}/reviews', [ProductReviewController::class, 'index'])->name('api.v1.products.reviews.index');
    Route::get('/products/{identifier}/related', [ProductController::class, 'related'])->name('api.v1.products.related');
    Route::get('/products/{identifier}', [ProductController::class, 'show'])->name('api.v1.products.show');

    // Shopping Cart (persistent guest token cookie/header or authenticated user)
    Route::prefix('cart')->group(function (): void {
        Route::get('/', [CartController::class, 'show'])->name('api.v1.cart.show');
        Route::post('/items', [CartController::class, 'addItem'])->name('api.v1.cart.items.store');
        Route::patch('/items/{item}', [CartController::class, 'updateItem'])->name('api.v1.cart.items.update');
        Route::delete('/items/{item}', [CartController::class, 'removeItem'])->name('api.v1.cart.items.destroy');
        Route::post('/coupon', [CartController::class, 'applyCoupon'])->name('api.v1.cart.coupon.apply');
        Route::delete('/coupon', [CartController::class, 'removeCoupon'])->name('api.v1.cart.coupon.remove');
        Route::post('/merge', [CartController::class, 'merge'])
            ->middleware(['auth:sanctum', 'active.account'])
            ->name('api.v1.cart.merge');
    });

    // Shipping & Order Confirmation lookup
    Route::get('/shipping-methods', [CheckoutController::class, 'shippingMethods'])->name('api.v1.shipping-methods.index');
    Route::get('/orders/{orderNumber}', [CheckoutController::class, 'showOrder'])->name('api.v1.orders.show');

    // Signed Stripe webhook endpoint (verified strictly via Stripe-Signature HMAC, never cookies/CSRF)
    Route::post('/webhooks/stripe', [WebhookController::class, 'stripe'])
        ->withoutMiddleware([ValidateCsrfToken::class, EnsureFrontendRequestsAreStateful::class])
        ->name('api.v1.webhooks.stripe');
});

Route::middleware('throttle:strict')->group(function (): void {
    Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])->name('api.v1.newsletter.subscribe');
    Route::post('/checkout/calculate', [CheckoutController::class, 'calculate'])->name('api.v1.checkout.calculate');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('api.v1.checkout.store');
    Route::post('/orders/{orderNumber}/payments', [PaymentController::class, 'initiate'])->name('api.v1.orders.payments.initiate');
    Route::post('/orders/{orderNumber}/payments/verify', [PaymentController::class, 'verify'])->name('api.v1.orders.payments.verify');
});

// Authenticated customer wishlist and order history endpoints
Route::middleware(['auth:sanctum', 'active.account', 'throttle:api'])->prefix('account')->group(function (): void {
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('api.v1.account.wishlist.index');
    Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('api.v1.account.wishlist.toggle');
    Route::delete('/wishlist/{product}', [WishlistController::class, 'destroy'])->name('api.v1.account.wishlist.destroy');

    Route::get('/orders', [CustomerOrderController::class, 'index'])->name('api.v1.account.orders.index');
    Route::get('/orders/{orderNumber}', [CustomerOrderController::class, 'show'])->name('api.v1.account.orders.show');
    Route::post('/orders/{orderNumber}/cancel', [CustomerOrderController::class, 'cancel'])->name('api.v1.account.orders.cancel');
});

Route::middleware(['auth:sanctum', 'active.account', 'throttle:strict'])->group(function (): void {
    Route::post('/products/{identifier}/reviews', [ProductReviewController::class, 'store'])->name('api.v1.products.reviews.store');
});

// Customer & general authentication
Route::prefix('auth')->group(function (): void {
    Route::middleware('throttle:auth')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register'])->name('api.v1.auth.register');
        Route::post('/login', [AuthController::class, 'login'])->name('api.v1.auth.login');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('api.v1.auth.forgot-password');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('api.v1.auth.reset-password');
    });

    Route::middleware(['auth:sanctum', 'active.account', 'throttle:api'])->group(function (): void {
        Route::get('/me', [AuthController::class, 'me'])->name('api.v1.auth.me');
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
    });
});

// Dedicated Administrator portal routes (never accessible to customers)
Route::prefix('admin')->group(function (): void {
    Route::post('/auth/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:auth')
        ->name('api.v1.admin.auth.login');

    Route::middleware(['auth:sanctum', 'active.account', 'admin.access', 'throttle:api'])->group(function (): void {
        Route::get('/auth/me', [AdminAuthController::class, 'me'])->name('api.v1.admin.auth.me');
        Route::post('/auth/logout', [AdminAuthController::class, 'logout'])->name('api.v1.admin.auth.logout');

        Route::get('/dashboard/summary', [AdminReportController::class, 'dashboardSummary'])
            ->name('api.v1.admin.dashboard.summary');

        Route::get('/reports/sales', [AdminReportController::class, 'salesReport'])
            ->middleware('permission:reports.view')
            ->name('api.v1.admin.reports.sales');

        Route::get('/settings', [AdminFoundationController::class, 'settings'])
            ->middleware('permission:settings.manage')
            ->name('api.v1.admin.settings');
        Route::put('/settings', [AdminFoundationController::class, 'updateSettings'])
            ->middleware('permission:settings.manage')
            ->name('api.v1.admin.settings.update');

        Route::get('/audit-logs', [AdminFoundationController::class, 'auditLogs'])
            ->middleware('permission:audit_logs.view')
            ->name('api.v1.admin.audit-logs');

        Route::middleware('permission:roles.manage')->group(function (): void {
            Route::get('/roles', [AdminSecurityController::class, 'rolesIndex'])->name('api.v1.admin.roles');
            Route::put('/roles/{role}/permissions', [AdminSecurityController::class, 'syncRolePermissions'])->name('api.v1.admin.roles.permissions');
            Route::get('/staff', [AdminSecurityController::class, 'staffIndex'])->name('api.v1.admin.staff.index');
            Route::put('/users/{user}/roles', [AdminSecurityController::class, 'syncUserRoles'])->name('api.v1.admin.users.roles');
        });

        // Customer management (view-only vs status update least privilege)
        Route::get('/customers', [AdminCustomerController::class, 'index'])
            ->middleware('permission:customers.view')
            ->name('api.v1.admin.customers.index');
        Route::get('/customers/{user}', [AdminCustomerController::class, 'show'])
            ->middleware('permission:customers.view')
            ->name('api.v1.admin.customers.show');
        Route::patch('/customers/{user}/status', [AdminCustomerController::class, 'updateStatus'])
            ->middleware('permission:settings.manage')
            ->name('api.v1.admin.customers.status');

        // Discounts & Coupons management
        Route::middleware('permission:discounts.manage')->group(function (): void {
            Route::get('/discounts', [AdminMarketingController::class, 'discountsIndex'])->name('api.v1.admin.discounts.index');
            Route::post('/discounts', [AdminMarketingController::class, 'storeDiscount'])->name('api.v1.admin.discounts.store');
            Route::patch('/discounts/{discount}', [AdminMarketingController::class, 'updateDiscount'])->name('api.v1.admin.discounts.update');
            Route::delete('/discounts/{discount}', [AdminMarketingController::class, 'destroyDiscount'])->name('api.v1.admin.discounts.destroy');

            Route::get('/coupons', [AdminMarketingController::class, 'couponsIndex'])->name('api.v1.admin.coupons.index');
            Route::post('/coupons', [AdminMarketingController::class, 'storeCoupon'])->name('api.v1.admin.coupons.store');
            Route::patch('/coupons/{coupon}', [AdminMarketingController::class, 'updateCoupon'])->name('api.v1.admin.coupons.update');
            Route::delete('/coupons/{coupon}', [AdminMarketingController::class, 'destroyCoupon'])->name('api.v1.admin.coupons.destroy');
        });

        Route::get('/inventory/check', [AdminFoundationController::class, 'inventoryCheck'])
            ->middleware('permission:inventory.manage')
            ->name('api.v1.admin.inventory.check');

        Route::get('/orders/check', [AdminFoundationController::class, 'ordersCheck'])
            ->middleware('permission:orders.manage')
            ->name('api.v1.admin.orders.check');

        // Admin Category Management
        Route::middleware('permission:categories.manage')->group(function (): void {
            Route::apiResource('/categories', AdminCategoryController::class)->names('api.v1.admin.categories');
        });

        // Admin Brand Management
        Route::middleware('permission:brands.manage')->group(function (): void {
            Route::apiResource('/brands', AdminBrandController::class)->names('api.v1.admin.brands');
        });

        // Admin Product, Variant, Image, Pricing & Compatibility Management
        Route::get('/products', [AdminProductController::class, 'index'])
            ->middleware('permission:products.view')
            ->name('api.v1.admin.products.index');
        Route::get('/products/{product}', [AdminProductController::class, 'show'])
            ->middleware('permission:products.view')
            ->name('api.v1.admin.products.show');

        Route::middleware('permission:products.manage')->group(function (): void {
            Route::post('/products', [AdminProductController::class, 'store'])->name('api.v1.admin.products.store');
            Route::put('/products/{product}', [AdminProductController::class, 'update'])->name('api.v1.admin.products.update');
            Route::patch('/products/{product}', [AdminProductController::class, 'update'])->name('api.v1.admin.products.patch');
            Route::post('/products/{product}/archive', [AdminProductController::class, 'archive'])->name('api.v1.admin.products.archive');
            Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])->name('api.v1.admin.products.destroy');

            Route::post('/products/{product}/variants', [AdminProductController::class, 'storeVariant'])->name('api.v1.admin.products.variants.store');
            Route::patch('/products/{product}/variants/{variant}', [AdminProductController::class, 'updateVariant'])->name('api.v1.admin.products.variants.update');
            Route::put('/products/{product}/pricing', [AdminProductController::class, 'updatePricing'])->name('api.v1.admin.products.pricing.update');
            Route::post('/products/{product}/images', [AdminProductController::class, 'uploadImage'])->name('api.v1.admin.products.images.store');
            Route::delete('/products/{product}/images/{image}', [AdminProductController::class, 'destroyImage'])->name('api.v1.admin.products.images.destroy');
            Route::put('/products/{product}/compatibilities', [AdminProductController::class, 'syncCompatibilities'])->name('api.v1.admin.products.compatibilities.sync');
        });

        // Admin Inventory & Stock Movements
        Route::middleware('permission:inventory.manage')->group(function (): void {
            Route::get('/inventory', [AdminInventoryController::class, 'index'])->name('api.v1.admin.inventory.index');
            Route::post('/inventory/{variant}/adjust', [AdminInventoryController::class, 'adjust'])->name('api.v1.admin.inventory.adjust');
            Route::get('/inventory/{variant}/movements', [AdminInventoryController::class, 'movements'])->name('api.v1.admin.inventory.movements');
        });

        // Admin Order Fulfillment, Shipments & Refunds
        Route::middleware('permission:orders.manage')->group(function (): void {
            Route::get('/orders', [AdminOrderController::class, 'index'])->name('api.v1.admin.orders.index');
            Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('api.v1.admin.orders.show');
            Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('api.v1.admin.orders.status');
        });

        Route::post('/orders/{order}/refund', [AdminOrderController::class, 'refund'])
            ->middleware('permission:orders.refund')
            ->name('api.v1.admin.orders.refund');

        Route::get('/payments', [AdminOrderController::class, 'payments'])
            ->middleware('permission:payments.view')
            ->name('api.v1.admin.payments.index');
    });
});
