<?php

namespace App\Http\Requests\Master;

use App\Enums\EmployeeLevel;
use App\Services\EmployeeImportService;
use App\Services\EmployeeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportEmployeesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'rows' => ['required', 'array', 'min:1', 'max:' . EmployeeImportService::MAX_ROWS],
            'rows.*.row' => ['required', 'integer', 'min:2'],
            'rows.*.employee_number' => ['required', 'string', 'regex:/^\d{6}$/'],
            'rows.*.full_name' => ['required', 'string', 'max:100'],
            'rows.*.department_id' => ['required', 'uuid', Rule::exists('departments', 'id')->where('is_active', true)->withoutTrashed()],
            'rows.*.level' => ['required', Rule::enum(EmployeeLevel::class)],
            'rows.*.approver_employee_numbers' => ['sometimes', 'array', 'max:' . EmployeeService::MAX_APPROVERS],
            'rows.*.approver_employee_numbers.*' => ['string', 'regex:/^\d{6}$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rows.required' => 'Tidak ada data karyawan untuk diimpor.',
            'rows.max' => 'Jumlah baris melebihi batas ' . EmployeeImportService::MAX_ROWS . '.',
            'rows.*.employee_number.regex' => 'NIK pada data ke-:position harus 6 digit angka.',
            'rows.*.department_id.exists' => 'Departemen pada data ke-:position tidak ditemukan atau sudah nonaktif.',
            'rows.*.approver_employee_numbers.max' => 'Atasan pada data ke-:position maksimal ' . EmployeeService::MAX_APPROVERS . '.',
            'rows.*.approver_employee_numbers.*.regex' => 'NIK atasan pada data ke-:position harus 6 digit angka.',
        ];
    }
}
