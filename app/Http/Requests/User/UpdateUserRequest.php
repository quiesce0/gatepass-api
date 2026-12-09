<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->route("user");

        return [
            "full_name" => ["required", "string", "max:100"],
            "email" => [
                "required",
                "email:rfc",
                "max:255",
                Rule::unique("users", "email")->ignore($user),
            ],
            "password" => ["nullable", "string", Password::defaults()],
            "role_id" => ["required", Rule::exists("roles", "id")],
            "department_id" => ["nullable", Rule::exists("departments", "id")],
            "is_active" => ["boolean"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            "email.unique" => "Email sudah dipakai.",
        ];
    }
}
