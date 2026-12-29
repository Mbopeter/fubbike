<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extends the default Laravel `users` table with e-commerce fields and creates
 * the Role-Based Access Control (RBAC) tables (`roles`, `permissions`, `role_user`,
 * and `permission_role`).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Extend users without modifying Laravel's default initial migration file.
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->boolean('is_active')->default(true)->after('password')->index();
            $table->timestamp('last_login_at')->nullable()->after('remember_token');
            // Soft deletes preserve historical orders, reviews, and audit logs.
            $table->softDeletes();
        });

        // Named access roles (e.g., super_admin, store_manager, inventory_clerk, customer).
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        // Granular permission keys grouped by module (e.g., products.manage, orders.refund).
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->string('module', 60)->index();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        // Many-to-many pivot assigning roles to users.
        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['role_id', 'user_id']);
        });

        // Many-to-many pivot granting permissions to roles.
        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['permission_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');

        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['phone', 'is_active', 'last_login_at']);
        });
    }
};
