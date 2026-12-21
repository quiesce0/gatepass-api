<?php

namespace App\Http\Resources;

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
            'employee_number' => $this->employee_number,
            'full_name' => $this->full_name,
            'department' => $this->whenLoaded('department', fn() => $this->department?->only(['id', 'name'])),
            'level' => $this->level,
            'self_approve' => $this->self_approve,
            'is_active' => $this->is_active,
            'approvers' => $this->whenLoaded(
                'approvers',
                fn() => $this->approvers
                    ->map(fn(Employee $approver) => $approver->only(['id', 'employee_number', 'full_name', 'level', 'is_active']))
                    ->values(),
            ),
            'subordinates_count' => $this->whenCounted('subordinates'),
            'has_account' => $this->when(
                array_key_exists('user_exists', $this->resource->getAttributes()),
                fn() => (bool) $this->user_exists,
            ),
        ];
    }
}
