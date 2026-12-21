<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    private const RELATIONS = ['employee.department', 'employee.activeSubordinates', 'roles'];

    public function __construct(private readonly AuthService $auth) {}

    public function login(LoginRequest $request): UserResource
    {
        $user = $this->auth->login(
            employeeNumber: $request->validated('employee_number'),
            password: $request->validated('password'),
            remember: $request->boolean('remember_me'),
        );

        $request->session()->regenerate();

        return new UserResource($user->loadMissing(self::RELATIONS));
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->loadMissing(self::RELATIONS));
    }

    public function changePassword(ChangePasswordRequest $request): Response
    {
        $this->auth->changePassword($request->user(), $request->validated('password'));

        return response()->noContent();
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
