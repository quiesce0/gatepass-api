<?php

namespace App\Http\Resources;

use App\Models\Department;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Employee */
class EmployeeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'national_id' => $this->national_id,
            'full_name' => $this->full_name,
            'department' => $this->whenLoaded('department', fn () => $this->department?->only(['id', 'name'])),
            'level' => $this->level,
            'is_active' => $this->is_active,
            'approving_departments' => $this->whenLoaded(
                'approvingDepartments',
                fn () => $this->approvingDepartments
                    ->map(fn (Department $department) => $department->only(['id', 'name']))
                    ->values(),
            ),
            'is_approver' => $this->whenLoaded(
                'approvingDepartments',
                fn () => $this->approvingDepartments->isNotEmpty(),
            ),
            'has_account' => $this->when(
                array_key_exists('user_exists', $this->resource->getAttributes()),
                fn () => (bool) $this->user_exists,
            ),
        ];
    }
}
