<?php

namespace App\Services;

use App\Enums\RoleCode;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserService
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{0: User, 1: string|null} The account and its generated password, null when the admin chose one.
     */
    public function create(array $data): array
    {
        $generated = empty($data['password']);
        $password = $data['password'] ?? $this->temporaryPassword();

        $user = DB::transaction(function () use ($data, $password): User {
            $user = User::create([
                'employee_id' => $data['employee_id'],
                'email' => $data['email'] ?? null,
                'password' => $password,
                'is_active' => true,
                'must_change_password' => $data['must_change_password'] ?? true,
            ]);

            $this->syncRoles($user, $data['roles'] ?? []);

            return $user;
        });

        return [$user, $generated ? $password : null];
    }

    /** @param array<string, mixed> $data */
    public function update(User $user, array $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor): User {
            Role::where('code', RoleCode::ADMIN->value)->lockForUpdate()->firstOrFail();

            $deactivating = array_key_exists('is_active', $data) && ! $data['is_active'];

            if ($deactivating && $user->is($actor)) {
                $this->fail('is_active', 'Anda tidak dapat menonaktifkan akun sendiri.');
            }

            $removingAdmin = isset($data['roles']) && ! in_array(RoleCode::ADMIN->value, $data['roles'], true);

            if (($deactivating || $removingAdmin) && $this->isLastAdmin($user)) {
                $this->fail($deactivating ? 'is_active' : 'roles', 'Admin terakhir tidak dapat dinonaktifkan atau dicabut.');
            }

            $user->fill(array_intersect_key($data, array_flip(['email', 'is_active'])))->save();

            if (isset($data['roles'])) {
                $this->syncRoles($user, $data['roles']);
            }

            if ($deactivating) {
                $this->revokeAccess($user);
            }

            return $user;
        });
    }

    public function resetPassword(User $user, User $actor): string
    {
        if ($user->is($actor)) {
            $this->fail('user', 'Gunakan menu ubah password untuk akun sendiri.');
        }

        $password = $this->temporaryPassword();

        DB::transaction(function () use ($user, $password): void {
            $user->fill([
                'password' => $password,
                'must_change_password' => true,
                'password_changed_at' => null,
            ])->save();

            $this->revokeAccess($user);
        });

        return $password;
    }

    /** @param list<string> $codes */
    private function syncRoles(User $user, array $codes): void
    {
        $codes = array_unique([...$codes, RoleCode::EMPLOYEE->value]);

        $user->roles()->sync(Role::whereIn('code', $codes)->pluck('id'));
    }

    private function isLastAdmin(User $user): bool
    {
        $adminIds = User::query()
            ->where('is_active', true)
            ->whereRelation('roles', 'code', RoleCode::ADMIN->value)
            ->limit(2)
            ->pluck('id');

        return $adminIds->count() === 1 && $adminIds->first() === $user->id;
    }

    private function revokeAccess(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        $user->tokens()->delete();

        DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
    }

    private function temporaryPassword(): string
    {
        return Str::password(12, symbols: false);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }
}
