<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards all `/api/v1/admin/*` endpoints.
 * Relies strictly on server-side database roles/permissions (`admin.access`)
 * and never trusts any role flags submitted by the frontend.
 */
class EnsureUserHasAdminAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            Log::channel('security')->warning('Non-admin user attempted to access admin endpoint.', [
                'user_id' => $user?->id,
                'path' => $request->path(),
                'method' => $request->method(),
                'ip' => $request->ip(),
            ]);

            return ApiResponse::error(
                message: 'Administrator access is required for this endpoint.',
                status: 403
            );
        }

        return $next($request);
    }
}
