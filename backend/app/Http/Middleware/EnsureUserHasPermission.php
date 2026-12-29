<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces least-privilege access on protected routes via granular permission slugs
 * (e.g., `permission:inventory.manage`, `permission:orders.manage`).
 */
class EnsureUserHasPermission
{
    public function handle(Request $request, Closure $next, string $permissionSlug): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasPermission($permissionSlug)) {
            Log::channel('security')->warning('Permission check denied.', [
                'user_id' => $user?->id,
                'required_permission' => $permissionSlug,
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            return ApiResponse::error(
                message: 'You do not have permission to perform this action.',
                status: 403
            );
        }

        return $next($request);
    }
}
