<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\ShippingMethod;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Clean production bootstrap seeder (`php artisan db:seed --class=ProductionSeeder --force`).
 *
 * Seeds ONLY non-demo production infrastructure:
 * - RBAC permissions and roles
 * - Commercial UK shipping methods and public store settings
 * - Optional initial Super Admin account strictly from `ADMIN_SEED_EMAIL` and `ADMIN_SEED_PASSWORD`
 *
 * Never seeds hardcoded demo passwords, `@example` customer accounts, or demo coupons.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Permissions & Roles
        $permissions = [
            ['slug' => 'admin.access', 'name' => 'Access Admin Dashboard', 'module' => 'core'],
            ['slug' => 'products.view', 'name' => 'View Products', 'module' => 'catalog'],
            ['slug' => 'products.manage', 'name' => 'Manage Products & Variants', 'module' => 'catalog'],
            ['slug' => 'categories.manage', 'name' => 'Manage Categories', 'module' => 'catalog'],
            ['slug' => 'brands.manage', 'name' => 'Manage Brands', 'module' => 'catalog'],
            ['slug' => 'inventory.manage', 'name' => 'Adjust Inventory & Stock', 'module' => 'inventory'],
            ['slug' => 'orders.manage', 'name' => 'Manage Orders & Shipments', 'module' => 'orders'],
            ['slug' => 'orders.refund', 'name' => 'Issue Order Refunds', 'module' => 'orders'],
            ['slug' => 'discounts.manage', 'name' => 'Manage Discounts & Coupons', 'module' => 'marketing'],
            ['slug' => 'customers.view', 'name' => 'View Customer Profiles', 'module' => 'customers'],
            ['slug' => 'payments.view', 'name' => 'View Payment Transactions', 'module' => 'payments'],
            ['slug' => 'reports.view', 'name' => 'View Reports', 'module' => 'reports'],
            ['slug' => 'audit_logs.view', 'name' => 'View Audit Logs', 'module' => 'security'],
            ['slug' => 'roles.manage', 'name' => 'Manage Roles & Permissions', 'module' => 'security'],
            ['slug' => 'settings.manage', 'name' => 'Manage Store Settings', 'module' => 'settings'],
        ];

        $permissionIds = [];
        foreach ($permissions as $item) {
            $perm = Permission::query()->updateOrCreate(
                ['slug' => $item['slug']],
                ['name' => $item['name'], 'module' => $item['module']]
            );
            $permissionIds[$item['slug']] = $perm->id;
        }

        $superAdmin = Role::query()->updateOrCreate(
            ['slug' => 'super_admin'],
            ['name' => 'Super Admin', 'description' => 'Full platform administration including role management']
        );
        $superAdmin->permissions()->sync(array_values($permissionIds));

        $storeAdmin = Role::query()->updateOrCreate(
            ['slug' => 'store_admin'],
            ['name' => 'Store Administrator', 'description' => 'Manages catalog, orders, inventory, marketing, reports, and settings']
        );
        $storeAdmin->permissions()->sync([
            $permissionIds['admin.access'],
            $permissionIds['products.view'],
            $permissionIds['products.manage'],
            $permissionIds['categories.manage'],
            $permissionIds['brands.manage'],
            $permissionIds['inventory.manage'],
            $permissionIds['orders.manage'],
            $permissionIds['orders.refund'],
            $permissionIds['discounts.manage'],
            $permissionIds['customers.view'],
            $permissionIds['payments.view'],
            $permissionIds['reports.view'],
            $permissionIds['audit_logs.view'],
            $permissionIds['settings.manage'],
        ]);

        Role::query()->updateOrCreate(
            ['slug' => 'inventory_manager'],
            ['name' => 'Inventory Manager', 'description' => 'Manages products, categories, brands, and stock levels']
        )->permissions()->sync([
            $permissionIds['admin.access'],
            $permissionIds['products.view'],
            $permissionIds['products.manage'],
            $permissionIds['categories.manage'],
            $permissionIds['brands.manage'],
            $permissionIds['inventory.manage'],
        ]);

        Role::query()->updateOrCreate(
            ['slug' => 'order_manager'],
            ['name' => 'Order Manager', 'description' => 'Manages customer orders, shipments, refunds, and payment views']
        )->permissions()->sync([
            $permissionIds['admin.access'],
            $permissionIds['orders.manage'],
            $permissionIds['orders.refund'],
            $permissionIds['customers.view'],
            $permissionIds['payments.view'],
            $permissionIds['reports.view'],
        ]);

        Role::query()->updateOrCreate(
            ['slug' => 'customer'],
            ['name' => 'Customer', 'description' => 'Standard storefront shopper']
        )->permissions()->sync([]);

        // 2. Commercial UK Shipping Methods
        ShippingMethod::query()->updateOrCreate(
            ['code' => 'uk-standard-parcel'],
            [
                'name' => 'UK Standard Parcel Delivery',
                'description' => 'Tracked parcel courier for spare parts, helmets, and accessories.',
                'carrier_type' => 'parcel',
                'base_rate' => '6.95',
                'free_threshold' => '75.00',
                'estimated_days_min' => 2,
                'estimated_days_max' => 4,
                'requires_signature' => false,
                'is_active' => true,
            ]
        );

        ShippingMethod::query()->updateOrCreate(
            ['code' => 'uk-vehicle-pallet'],
            [
                'name' => 'UK Palletized Vehicle Delivery (Signature Required)',
                'description' => 'Specialist boxed vehicle delivery Monday–Friday with mandatory adult signature.',
                'carrier_type' => 'pallet_freight',
                'base_rate' => '39.95',
                'free_threshold' => null,
                'estimated_days_min' => 2,
                'estimated_days_max' => 5,
                'requires_signature' => true,
                'is_active' => true,
            ]
        );

        ShippingMethod::query()->updateOrCreate(
            ['code' => 'showroom-collection'],
            [
                'name' => 'Showroom Click & Collect',
                'description' => 'Collect directly from our Melton Mowbray showroom once pre-delivery inspection is complete.',
                'carrier_type' => 'collection',
                'base_rate' => '0.00',
                'free_threshold' => null,
                'estimated_days_min' => 1,
                'estimated_days_max' => 2,
                'requires_signature' => true,
                'is_active' => true,
            ]
        );

        // 3. Commercial Store Settings
        StoreSetting::query()->updateOrCreate(
            ['key' => 'store_name'],
            ['group' => 'general', 'value' => 'ApexTrail', 'is_public' => true]
        );
        StoreSetting::query()->updateOrCreate(
            ['key' => 'announcement_bar'],
            [
                'group' => 'storefront',
                'value' => [
                    'enabled' => true,
                    'text' => 'Fast UK Dispatch on In-Stock Off-Road Bikes, Quads & OEM Spare Parts.',
                ],
                'is_public' => true,
            ]
        );

        // 4. Optional environment-supplied initial Super Admin
        $adminEmail = env('ADMIN_SEED_EMAIL');
        $adminPassword = env('ADMIN_SEED_PASSWORD');

        if (is_string($adminEmail) && $adminEmail !== '' && is_string($adminPassword) && strlen($adminPassword) >= 12) {
            $admin = User::query()->updateOrCreate(
                ['email' => strtolower(trim($adminEmail))],
                [
                    'name' => 'ApexTrail Administrator',
                    'password' => Hash::make($adminPassword),
                    'email_verified_at' => now(),
                    'is_active' => true,
                ]
            );
            $admin->roles()->sync([$superAdmin->id]);
        }
    }
}
