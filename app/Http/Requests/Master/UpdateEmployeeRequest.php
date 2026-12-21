<?php

namespace App\Http\Requests\Master;

use App\Enums\EmployeeLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'employee_number' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('employees', 'employee_number')->withoutTrashed()->ignore($this->route('employee'))],
            'full_name' => ['sometimes', 'required', 'string', 'max:100'],
            'department_id' => ['sometimes', 'required', 'uuid', Rule::exists('departments', 'id')->withoutTrashed()],
            'level' => ['sometimes', 'required', Rule::enum(EmployeeLevel::class)],
            'is_active' => ['sometimes', 'boolean'],
            'self_approve' => ['sometimes', 'boolean'],
            'approver_ids' => ['sometimes', 'array', 'max:5'],
            'approver_ids.*' => ['distinct', 'uuid', Rule::exists('employees', 'id')->withoutTrashed()],
        ];
    }
}
