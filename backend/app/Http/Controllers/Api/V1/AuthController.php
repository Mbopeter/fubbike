<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Auth\ForgotPasswordRequest;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Requests\Api\V1\Auth\ResetPasswordRequest;
use App\Http\Resources\Api\V1\AuthUserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Handles customer registration, login, logout, session identity lookup,
 * and password recovery under `/api/v1/auth/*`.
 */
class AuthController extends ApiController
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    /**
     * Registers a new customer account (`customer` role enforced server-side).
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->registerCustomer($request->validated(), $request);

        return $this->success(
            data: [
                'user' => new AuthUserResource($result['user']),
                'auth_mode' => $result['token'] ? 'token' : 'cookie',
                'token' => $result['token'],
            ],
            message: 'Registration completed successfully.',
            status: 201
        );
    }

    /**
     * Authenticates an active user account via Sanctum SPA session or API token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated(), $request, requireAdmin: false);

        return $this->success(
            data: [
                'user' => new AuthUserResource($result['user']),
                'auth_mode' => $result['token'] ? 'token' : 'cookie',
                'token' => $result['token'],
            ],
            message: 'Logged in successfully.'
        );
    }

    /**
     * Logs out the authenticated user and invalidates session/token credentials.
     */
    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request);

        return $this->success(message: 'Logged out successfully.');
    }

    /**
     * Returns the currently authenticated user profile and server-derived permissions.
     */
    public function me(Request $request): JsonResponse
    {
        return $this->success(
            data: new AuthUserResource($request->user()->load('roles.permissions')),
            message: 'Authenticated user retrieved.'
        );
    }

    /**
     * Dispatches a password reset email without revealing account existence.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->authService->sendPasswordResetLink($request->validated('email'), $request);

        return $this->success(
            message: 'If an account matches that email address, a password reset link has been sent.'
        );
    }

    /**
     * Resets the account password using a valid single-use reset token.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->authService->resetPassword($request->validated(), $request);

        return $this->success(message: 'Your password has been reset successfully.');
    }
}
