<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Super-Admin-only RBAC management endpoints (`roles.manage`) for inspecting
 * and updating role permission matrices and staff role assignments.
 */
class AdminSecurityController extends ApiController
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function rolesIndex(): JsonResponse
    {
        Gate::authorize('viewAny', Role::class);

        $roles = Role::query()
            ->with('permissions:id,slug,name,module')
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'description']);

        $permissions = Permission::query()
            ->orderBy('module')
            ->orderBy('id')
            ->get(['id', 'slug', 'name', 'module']);

        return $this->success(
            data: [
                'roles' => $roles,
                'permissions' => $permissions,
            ],
            message: 'RBAC roles and permissions retrieved.'
        );
    }

    public function syncRolePermissions(Request $request, Role $role): JsonResponse
    {
        Gate::authorize('update', $role);

        if ($role->slug === 'super_admin') {
            return $this->error(
                message: 'Super Admin role retains full platform permissions and cannot be restricted.',
                status: 422
            );
        }

        $validated = $request->validate([
            'permission_ids' => ['required', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $before = $role->permissions()->pluck('slug')->values()->all();
        $role->permissions()->sync($validated['permission_ids']);
        $after = $role->permissions()->pluck('slug')->values()->all();

        $this->auditLogService->record(
            action: 'role.permissions_synced',
            auditableType: Role::class,
            auditableId: $role->id,
            actor: $request->user(),
            oldValues: ['permissions' => $before],
            newValues: ['permissions' => $after],
            request: $request
        );

        return $this->success(
            data: $role->fresh('permissions:id,slug,name,module'),
            message: 'Role permissions updated.'
        );
    }

    public function staffIndex(): JsonResponse
    {
        Gate::authorize('viewAny', Role::class);

        $staff = User::query()
            ->whereHas('roles', static fn ($q) => $q->where('slug', '!=', 'customer'))
            ->with('roles:id,name,slug')
            ->orderBy('id')
            ->get(['id', 'name', 'email', 'is_active', 'last_login_at']);

        return $this->success(data: $staff, message: 'Staff accounts retrieved.');
    }

    public function syncUserRoles(Request $request, User $user): JsonResponse
    {
        Gate::authorize('viewAny', Role::class);

        $validated = $request->validate([
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        $superAdminRoleId = Role::query()->where('slug', 'super_admin')->value('id');
        if ($user->id === $request->user()->id && $superAdminRoleId && ! in_array((int) $superAdminRoleId, array_map('intval', $validated['role_ids']), true)) {
            return $this->error(message: 'You cannot remove your own Super Admin role.', status: 422);
        }

        $before = $user->roles()->pluck('slug')->values()->all();
        $user->roles()->sync($validated['role_ids']);
        $after = $user->roles()->pluck('slug')->values()->all();

        $this->auditLogService->record(
            action: 'user.roles_synced',
            auditableType: User::class,
            auditableId: $user->id,
            actor: $request->user(),
            oldValues: ['roles' => $before],
            newValues: ['roles' => $after],
            request: $request
        );

        return $this->success(
            data: $user->fresh('roles:id,name,slug'),
            message: 'User role assignments updated.'
        );
    }
}
