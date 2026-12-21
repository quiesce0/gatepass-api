<?php

namespace App\Http\Requests\Master;

use App\Enums\RoleCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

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
                Rule::exists('employees', 'id')->where('is_active', true)->withoutTrashed(),
                Rule::unique('users', 'employee_id')->withoutTrashed(),
            ],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->withoutTrashed()],
            'password' => ['nullable', 'string', Password::min(8)->letters()->numbers()],
            'must_change_password' => ['sometimes', 'boolean'],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['distinct', Rule::enum(RoleCode::class)],
        ];
    }
}
