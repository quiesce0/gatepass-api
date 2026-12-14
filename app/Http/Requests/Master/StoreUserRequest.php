<?php

namespace App\Http\Requests\Master;

use App\Enums\RoleCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'employee_id' => [
                'required',
                'uuid',
                Rule::exists('employees', 'id')->where('is_active', true),
                Rule::unique('users', 'employee_id'),
            ],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['distinct', Rule::enum(RoleCode::class)],
        ];
    }
}
