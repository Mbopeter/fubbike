<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Resources\Api\V1\AuthUserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Dedicated administrator authentication controller (`/api/v1/admin/auth/*`).
 * Rejects standard customer accounts at login before establishing any admin session.
 */
class AdminAuthController extends ApiController
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    /**
     * Authenticates a staff account holding `admin.access` permission.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated(), $request, requireAdmin: true);

        return $this->success(
            data: [
                'user' => new AuthUserResource($result['user']),
                'auth_mode' => $result['token'] ? 'token' : 'cookie',
                'token' => $result['token'],
            ],
            message: 'Administrator login successful.'
        );
    }

    /**
     * Terminates the current administrator session or token.
     */
    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request);

        return $this->success(message: 'Administrator logged out successfully.');
    }

    /**
     * Returns the authenticated administrator profile and permissions.
     */
    public function me(Request $request): JsonResponse
    {
        return $this->success(
            data: new AuthUserResource($request->user()->load('roles.permissions')),
            message: 'Administrator profile retrieved.'
        );
    }
}
