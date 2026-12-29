<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures the authenticated account remains active (`is_active === true`).
 * If an administrator suspends a user mid-session, this middleware revokes their
 * current access token or session and rejects the request immediately.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            Log::channel('security')->warning('Inactive account blocked from authenticated endpoint.', [
                'user_id' => $user?->id,
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            $token = ($user && method_exists($user, 'currentAccessToken')) ? $user->currentAccessToken() : null;
            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            }

            if ($request->hasSession()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return ApiResponse::error(
                message: 'Your account is inactive. Please contact support.',
                status: 403
            );
        }

        return $next($request);
    }
}
