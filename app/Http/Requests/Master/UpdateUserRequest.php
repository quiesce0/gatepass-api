<?php

namespace App\Http\Requests\Master;

use App\Enums\RoleCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('users', 'email')->withoutTrashed()->ignore($this->route('user'))],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['distinct', Rule::enum(RoleCode::class)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
