<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Projects authenticated user attributes safely for frontend consumption.
 * Excludes password hashes and remember tokens while exposing authoritative
 * server-derived RBAC roles and permission slugs.
 */
class AuthUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $roles = $this->roles()->pluck('slug')->values()->all();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_active' => (bool) $this->is_active,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'roles' => $roles,
            'permissions' => $this->permissionSlugs(),
            'is_admin' => $this->isAdmin(),
        ];
    }
}
