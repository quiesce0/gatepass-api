<?php

namespace App\Http\Controllers\Api\Master;

use App\Enums\RoleCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreUserRequest;
use App\Http\Requests\Master\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const RELATIONS = ['employee.department', 'employee.activeSubordinates', 'roles'];

    public function __construct(private readonly UserService $users) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'department_id' => ['nullable', 'uuid'],
            'role' => ['nullable', Rule::enum(RoleCode::class)],
            'status' => ['nullable', 'in:active,inactive'],
            'per_page' => ['integer', 'min:1', 'max:100'],
        ]);

        $users = User::query()
            ->with(self::RELATIONS)
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';

                $query->whereHas('employee', fn (Builder $employee) => $employee->where(
                    fn (Builder $match) => $match
                        ->where('full_name', 'like', $like)
                        ->orWhere('employee_number', 'like', $like),
                ));
            })
            ->when($filters['department_id'] ?? null, fn (Builder $query, string $id) => $query->whereRelation('employee', 'department_id', $id))
            ->when($filters['role'] ?? null, fn (Builder $query, string $code) => $query->whereRelation('roles', 'code', $code))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('is_active', $status === 'active'))
            ->orderBy(Employee::select('full_name')->whereColumn('employees.id', 'users.employee_id'))
            ->orderBy('id')
            ->paginate($request->integer('per_page', 25));

        return UserResource::collection($users);
    }

    public function options(): JsonResponse
    {
        return response()->json([
            'data' => [
                'roles' => array_map(
                    fn (RoleCode $role): array => ['code' => $role->value, 'name' => $role->label()],
                    RoleCode::cases(),
                ),
                'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
                'employees' => Employee::query()
                    ->with('department:id,name')
                    ->where('is_active', true)
                    ->doesntHave('user')
                    ->orderBy('full_name')
                    ->get(['id', 'employee_number', 'full_name', 'department_id'])
                    ->map(fn (Employee $employee): array => [
                        'id' => $employee->id,
                        'employee_number' => $employee->employee_number,
                        'full_name' => $employee->full_name,
                        'department' => $employee->department?->name,
                    ]),
            ],
        ]);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        [$user, $password] = $this->users->create($request->validated());

        return (new UserResource($user->load(self::RELATIONS)))
            ->additional(['temporary_password' => $password])
            ->response()
            ->setStatusCode(201);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user->load(self::RELATIONS));
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $user = $this->users->update($user, $request->validated(), $request->user());

        return new UserResource($user->load(self::RELATIONS));
    }

    public function destroy(Request $request, User $user): Response
    {
        $this->users->update($user, ['is_active' => false], $request->user());
        $user->delete();

        return response()->noContent();
    }

    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $password = $this->users->resetPassword($user, $request->user());

        return response()->json(['temporary_password' => $password]);
    }
}
