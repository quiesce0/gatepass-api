<?php

namespace App\Http\Requests\Report;

use App\Enums\OwnershipStatus;
use App\Enums\PermitStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'date_field' => ['nullable', Rule::in(['planned_out_at', 'created_at'])],
            'group_by' => ['nullable', Rule::in(['day', 'month', 'year'])],
            'status' => ['nullable', Rule::enum(PermitStatus::class)],
            'department_id' => ['nullable', 'uuid'],
            'category_id' => ['nullable', 'uuid'],
            'ownership_status' => ['nullable', Rule::enum(OwnershipStatus::class)],
            'requester_id' => ['nullable', 'uuid'],
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(['total', 'approved', 'rejected', 'pending', 'cancelled', 'outstanding', 'overdue', 'name'])],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'overdue_only' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, mixed> */
    public function filters(): array
    {
        $validated = $this->validated();

        $dateField = $validated['date_field'] ?? 'planned_out_at';
        $groupBy = $validated['group_by'] ?? 'month';

        $from = isset($validated['from'])
            ? Carbon::createFromFormat('Y-m-d', $validated['from'])->startOfDay()
            : match ($groupBy) {
                'year' => now()->subYears(4)->startOfYear(),
                default => now()->startOfMonth(),
            };

        $to = isset($validated['to'])
            ? Carbon::createFromFormat('Y-m-d', $validated['to'])->endOfDay()
            : match ($groupBy) {
                'year' => now()->endOfYear(),
                default => now()->endOfMonth(),
            };

        return [
            'from' => $from,
            'to' => $to,
            'date_field' => $dateField,
            'group_by' => $groupBy,
            'status' => $validated['status'] ?? null,
            'department_id' => $validated['department_id'] ?? null,
            'category_id' => $validated['category_id'] ?? null,
            'ownership_status' => $validated['ownership_status'] ?? null,
            'requester_id' => $validated['requester_id'] ?? null,
            'q' => isset($validated['q']) ? trim($validated['q']) : null,
            'sort' => $validated['sort'] ?? 'total',
            'dir' => $validated['dir'] ?? 'desc',
            'per_page' => (int) ($validated['per_page'] ?? 25),
            'overdue_only' => $this->boolean('overdue_only'),
        ];
    }
}
