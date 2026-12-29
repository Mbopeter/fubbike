<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds clearly fictional development RBAC roles (`super_admin`, `store_admin`,
 * `inventory_manager`, `order_manager`, `customer`), granular permissions,
 * and demo accounts for local testing. Never use these demo credentials in production.
 */
class RbacSeeder extends Seeder
{
    public function run(): void
    {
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

        // 1. Super Admin: unrestricted access across all modules including RBAC management.
        $superAdmin = Role::query()->updateOrCreate(
            ['slug' => 'super_admin'],
            ['name' => 'Super Admin', 'description' => 'Full platform administration including role management']
        );
        $superAdmin->permissions()->sync(array_values($permissionIds));

        // 2. Store Administrator: full store operations except modifying RBAC roles.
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

        // 3. Inventory Manager: catalog taxonomy and stock ledger control only.
        $inventoryManager = Role::query()->updateOrCreate(
            ['slug' => 'inventory_manager'],
            ['name' => 'Inventory Manager', 'description' => 'Manages products, categories, brands, and stock levels']
        );
        $inventoryManager->permissions()->sync([
            $permissionIds['admin.access'],
            $permissionIds['products.view'],
            $permissionIds['products.manage'],
            $permissionIds['categories.manage'],
            $permissionIds['brands.manage'],
            $permissionIds['inventory.manage'],
        ]);

        // 4. Order Manager: fulfillment, refunds, customer lookups, and payment monitoring only.
        $orderManager = Role::query()->updateOrCreate(
            ['slug' => 'order_manager'],
            ['name' => 'Order Manager', 'description' => 'Manages customer orders, shipments, refunds, and payment views']
        );
        $orderManager->permissions()->sync([
            $permissionIds['admin.access'],
            $permissionIds['orders.manage'],
            $permissionIds['orders.refund'],
            $permissionIds['customers.view'],
            $permissionIds['payments.view'],
            $permissionIds['reports.view'],
        ]);

        // 5. Customer: zero administrative permissions.
        $customerRole = Role::query()->updateOrCreate(
            ['slug' => 'customer'],
            ['name' => 'Customer', 'description' => 'Standard storefront shopper']
        );
        $customerRole->permissions()->sync([]);

        // Fictional local development accounts only.
        $adminUser = User::query()->updateOrCreate(
            ['email' => 'dev-admin@apextrail.example'],
            [
                'name' => 'Dev Admin (Fictional)',
                'phone' => '+44 1664 000001',
                'password' => Hash::make('DevAdminPass!2026'),
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );
        $adminUser->roles()->sync([$superAdmin->id]);

        $customerUser = User::query()->updateOrCreate(
            ['email' => 'dev-rider@apextrail.example'],
            [
                'name' => 'Alex Mercer (Fictional Customer)',
                'phone' => '+44 7700 900123',
                'password' => Hash::make('DevRiderPass!2026'),
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );
        $customerUser->roles()->sync([$customerRole->id]);

        // Optional environment-supplied local owner/admin account (kept strictly in gitignored .env)
        $seedEmail = env('ADMIN_SEED_EMAIL');
        $seedPassword = env('ADMIN_SEED_PASSWORD');

        if (is_string($seedEmail) && $seedEmail !== '' && is_string($seedPassword) && strlen($seedPassword) >= 8) {
            $ownerAdmin = User::query()->updateOrCreate(
                ['email' => strtolower(trim($seedEmail))],
                [
                    'name' => 'ApexTrail Administrator',
                    'password' => Hash::make($seedPassword),
                    'email_verified_at' => now(),
                    'is_active' => true,
                ]
            );
            $ownerAdmin->roles()->sync([$superAdmin->id]);
        }
    }
}
