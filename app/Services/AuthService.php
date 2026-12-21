<?php

namespace App\Services;

use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(private readonly Request $request) {}

    /** @throws ValidationException */
    public function login(string $employeeNumber, string $password, bool $remember = false): User
    {
        $user = User::query()
            ->with('employee')
            ->whereRelation('employee', 'employee_number', $employeeNumber)
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            $this->fail($employeeNumber, $user, $user ? 'invalid_credentials' : 'user_not_found', 'NIK atau password salah.');
        }

        if (! $user->is_active || ! $user->employee->is_active) {
            $this->fail($employeeNumber, $user, 'inactive_account', 'Akun Anda tidak aktif. Hubungi administrator.');
        }

        $user->forceFill(['last_login_at' => now()])->save();

        Auth::guard('web')->login($user, $remember);

        $this->recordAttempt($employeeNumber, $user);

        return $user;
    }

    public function changePassword(User $user, string $password): void
    {
        DB::transaction(function () use ($user, $password): void {
            $user->forceFill([
                'password' => $password,
                'must_change_password' => false,
                'password_changed_at' => now(),
                'remember_token' => Str::random(60),
            ])->save();

            $user->tokens()->delete();

            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $this->request->session()->getId())
                ->delete();
        });

        $this->request->session()->forget(['password_hash_web', 'password_hash_sanctum']);
        $this->request->session()->regenerate();
    }

    public function logout(): void
    {
        Auth::guard('web')->logout();
    }

    /** @throws ValidationException */
    private function fail(string $employeeNumber, ?User $user, string $reason, string $message): never
    {
        $this->recordAttempt($employeeNumber, $user, $reason);

        throw ValidationException::withMessages(['employee_number' => [$message]]);
    }

    private function recordAttempt(string $employeeNumber, ?User $user, ?string $failureReason = null): void
    {
        LoginAttempt::query()->create([
            'user_id' => $user?->id,
            'identifier' => $employeeNumber,
            'ip_address' => $this->request->ip() ?? '0.0.0.0',
            'user_agent' => mb_substr((string) $this->request->userAgent(), 0, 255),
            'is_success' => $failureReason === null,
            'failure_reason' => $failureReason,
            'attempted_at' => now(),
        ]);
    }
}
