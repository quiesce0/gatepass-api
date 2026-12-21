<?php

namespace App\Services;

use App\Enums\PermitStatus;
use App\Enums\RoleCode;
use App\Models\Employee;
use App\Models\Permit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PermitAccess
{
    public function isAdmin(User $user): bool
    {
        $user->loadMissing('roles');

        return $user->roles->contains('code', RoleCode::ADMIN->value);
    }

    public function can(User $user, string $permission): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        $user->loadMissing('roles.permissions');

        return $user->roles->contains(
            fn (Role $role): bool => $role->permissions->contains('code', $permission),
        );
    }

    /** Diri sendiri, bawahan langsung, atau siapa saja bila admin. */
    public function assertCanSubmitFor(User $creator, Employee $requester): void
    {
        if ($this->isAdmin($creator) || $creator->employee_id === $requester->id) {
            return;
        }

        $isSupervisor = DB::table('employee_approvers')
            ->where('employee_id', $requester->id)
            ->where('approver_id', $creator->employee_id)
            ->exists();

        if (! $isSupervisor) {
            throw ValidationException::withMessages([
                'requester_id' => ['Anda tidak berwenang mengajukan izin untuk karyawan ini.'],
            ]);
        }
    }

    /** @return Builder<Employee> Karyawan aktif yang boleh dipilih sebagai pemohon oleh $user. */
    public function requesterQuery(User $user): Builder
    {
        $query = Employee::query()->where('is_active', true);

        if ($this->isAdmin($user)) {
            return $query;
        }

        return $query->where(fn (Builder $scope) => $scope
            ->whereKey($user->employee_id)
            ->orWhereIn('id', DB::table('employee_approvers')
                ->select('employee_id')
                ->where('approver_id', $user->employee_id)));
    }

    /**
     * Izin yang boleh dilihat $user: semua (view_all), atau miliknya, buatannya,
     * milik bawahan langsung, atau yang menunggu persetujuannya (snapshot atasan).
     *
     * @param  Builder<Permit>  $query
     * @return Builder<Permit>
     */
    public function visibleTo(Builder $query, User $user): Builder
    {
        if ($this->can($user, 'permit.view_all')) {
            return $query;
        }

        $employeeId = $user->employee_id;

        return $query->where(fn (Builder $visible) => $visible
            ->where('requester_id', $employeeId)
            ->orWhere('created_by', $user->id)
            ->orWhereIn('requester_id', DB::table('employee_approvers')
                ->select('employee_id')
                ->where('approver_id', $employeeId))
            ->orWhereIn('id', DB::table('approval_steps')
                ->join('approval_step_approvers as asa', 'asa.step_id', '=', 'approval_steps.id')
                ->where('asa.employee_id', $employeeId)
                ->select('approval_steps.permit_id')));
    }

    public function canCancel(User $user, Permit $permit): bool
    {
        return $permit->status === PermitStatus::Pending
            && ($this->isAdmin($user)
                || $user->employee_id === $permit->requester_id
                || $user->id === $permit->created_by);
    }
}
