<?php

namespace App\Http\Controllers\Api\Master;

use App\Enums\EmployeeLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreEmployeeRequest;
use App\Http\Requests\Master\UpdateEmployeeRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\Department;
use App\Models\Employee;
use App\Services\EmployeeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    private const RELATIONS = ['department', 'approvers'];

    public function __construct(private readonly EmployeeService $employees) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'department_id' => ['nullable', 'uuid'],
            'level' => ['nullable', Rule::enum(EmployeeLevel::class)],
            'status' => ['nullable', 'in:active,inactive'],
            'approver_id' => ['nullable', 'uuid'],
            'without_approver' => ['nullable', 'boolean'],
            'per_page' => ['integer', 'min:1', 'max:100'],
        ]);

        $employees = Employee::query()
            ->with(self::RELATIONS)
            ->withCount('subordinates')
            ->withExists('user')
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';

                $query->where(fn (Builder $match) => $match
                    ->where('full_name', 'like', $like)
                    ->orWhere('employee_number', 'like', $like));
            })
            ->when(
                $filters['department_id'] ?? null,
                fn (Builder $query, string $id) => $query->where('department_id', $id),
            )
            ->when(
                $filters['level'] ?? null,
                fn (Builder $query, string $level) => $query->where('level', $level),
            )
            ->when(
                $filters['status'] ?? null,
                fn (Builder $query, string $status) => $query->where('is_active', $status === 'active'),
            )
            ->when(
                $filters['approver_id'] ?? null,
                fn (Builder $query, string $id) => $query->whereHas(
                    'approvers',
                    fn (Builder $approver) => $approver->where('employee_approvers.approver_id', $id),
                ),
            )
            ->when($request->boolean('without_approver'), fn (Builder $query) => $query
                ->where('level', '<>', EmployeeLevel::MANAGER->value)
                ->where('self_approve', false)
                ->whereNotExists(fn ($approver) => $approver
                    ->select(DB::raw(1))
                    ->from('employee_approvers as ea')
                    ->join('employees as a', 'a.id', '=', 'ea.approver_id')
                    ->whereColumn('ea.employee_id', 'employees.id')
                    ->where('a.is_active', true)
                    ->whereNull('a.deleted_at')))
            ->orderBy('full_name')
            ->orderBy('id')
            ->paginate($request->integer('per_page', 25));

        return EmployeeResource::collection($employees);
    }

    public function options(): JsonResponse
    {
        return response()->json([
            'data' => [
                'levels' => array_map(
                    fn (EmployeeLevel $level): array => [
                        'value' => $level->value,
                        'label' => $level->label(),
                    ],
                    EmployeeLevel::cases(),
                ),
                'departments' => Department::query()
                    ->orderBy('name')
                    ->get(['id', 'name', 'is_active']),
                'approvers' => Employee::query()
                    ->where('is_active', true)
                    ->whereIn('level', [
                        EmployeeLevel::SUPERVISOR->value,
                        EmployeeLevel::MANAGER->value,
                    ])
                    ->orderBy('full_name')
                    ->get([
                        'id',
                        'employee_number',
                        'full_name',
                        'level',
                        'department_id',
                    ]),
            ],
        ]);
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        $employee = $this->employees->create($request->validated());

        return $this->resource($employee)->response()->setStatusCode(201);
    }

    public function show(Employee $employee): EmployeeResource
    {
        return $this->resource($employee);
    }

    public function update(
        UpdateEmployeeRequest $request,
        Employee $employee,
    ): EmployeeResource {
        return $this->resource(
            $this->employees->update($employee, $request->validated()),
        );
    }

    public function destroy(Employee $employee): JsonResponse
    {
        $deleted = $this->employees->destroy($employee);

        return response()->json([
            'deleted' => $deleted,
            'message' => $deleted
                ? 'Karyawan dihapus.'
                : 'Karyawan sudah dipakai, sehingga hanya dinonaktifkan.',
        ]);
    }

    private function resource(Employee $employee): EmployeeResource
    {
        return new EmployeeResource(
            $employee
                ->load(self::RELATIONS)
                ->loadCount('subordinates')
                ->loadExists('user'),
        );
    }
}
