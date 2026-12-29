<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

/**
 * Authorizes read-only access to security and operational audit logs.
 */
class AuditLogPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, 'audit_logs.view');
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        return $this->hasPermission($user, 'audit_logs.view');
    }
}
