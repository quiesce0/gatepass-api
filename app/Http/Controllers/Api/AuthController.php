<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

use function response;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    /**
     * Authenticate the user and return the user with role and department.
     */
    public function login(LoginRequest $request): UserResource
    {
        $user = $this->auth->login(
            email: $request->validated("email"),
            password: $request->validated("password"),
            remember: $request->boolean("rememberMe"),
        );

        $request->session()->regenerate();

        return new UserResource($user->loadMissing(["role", "department"]));
    }

    /**
     * Return the currently authenticated user with role and department.
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->loadMissing(["role", "department"]));
    }

    /**
     * End the session and rotate the CSRF token.
     */
    public function logout(Request $request): Response
    {
        $this->auth->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
