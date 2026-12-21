<?php

namespace App\Http\Resources;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_number' => $this->whenLoaded('employee', fn () => $this->employee->employee_number),
            'full_name' => $this->whenLoaded('employee', fn () => $this->employee->full_name),
            'employee_id' => $this->employee_id,
            'email' => $this->email,
            'roles' => $this->whenLoaded(
                'roles',
                fn () => $this->roles->map(fn (Role $role) => $role->only(['code', 'name']))->values(),
            ),
            'department' => $this->whenLoaded(
                'employee',
                fn () => $this->employee->department?->only(['id', 'name']),
            ),
            'is_approver' => $this->when(
                $this->relationLoaded('employee') && $this->employee->relationLoaded('activeSubordinates'),
                fn () => $this->employee->activeSubordinates->isNotEmpty(),
            ),
            'is_active' => $this->is_active,
            'must_change_password' => $this->must_change_password,
            'last_login_at' => $this->last_login_at,
        ];
    }
}
