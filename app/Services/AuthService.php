<?php

namespace App\Services;

use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(private readonly Request $request) {}

    /**
     * Authenticate a user and record the login attempt.
     *
     * @throws ValidationException
     */
    public function login(
        string $email,
        string $password,
        bool $remember = false,
    ): User {
        $user = User::query()->where("email", $email)->first();

        if (!$user || !Hash::check($password, $user->password)) {
            $this->recordAttempt(
                email: $email,
                user: $user,
                isSuccess: false,
                failureReason: "invalid_credentials",
            );

            throw ValidationException::withMessages([
                "email" => ["Email atau password salah."],
            ]);
        }

        if (!$user->is_active) {
            $this->recordAttempt(
                email: $email,
                user: $user,
                isSuccess: false,
                failureReason: "inactive_account",
            );

            throw ValidationException::withMessages([
                "email" => ["Akun Anda tidak aktif. Hubungi administrator."],
            ]);
        }

        $user->forceFill([
            "last_login_at" => now(),
        ])->save();

        Auth::guard("web")->login($user, $remember);

        $this->recordAttempt(
            email: $email,
            user: $user,
            isSuccess: true,
        );

        return $user;
    }

    private function recordAttempt(
        string $email,
        ?User $user,
        bool $isSuccess,
        ?string $failureReason = null,
    ): void {
        LoginAttempt::query()->create([
            "user_id" => $user?->id,
            "email" => $email,
            "ip_address" => $this->request->ip() ?? "0.0.0.0",
            "user_agent" => mb_substr((string) $this->request->userAgent(), 0, 255),
            "is_success" => $isSuccess,
            "failure_reason" => $failureReason,
            "attempted_at" => now(),
        ]);
    }

    public function logout(): void
    {
        Auth::guard("web")->logout();
    }
}
