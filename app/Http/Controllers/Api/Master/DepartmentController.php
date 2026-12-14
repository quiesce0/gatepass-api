<?php

namespace App\Http\Controllers\Api\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreDepartmentRequest;
use App\Http\Requests\Master\UpdateDepartmentRequest;
use App\Http\Resources\DepartmentResource;
use App\Models\Department;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class DepartmentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
            'per_page' => ['integer', 'min:1', 'max:100'],
        ]);

        $departments = Department::query()
            ->withCount('employees')
            ->with('approvers')
            ->when($filters['q'] ?? null, fn (Builder $query, string $search) => $query->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 25));

        return DepartmentResource::collection($departments);
    }

    public function store(StoreDepartmentRequest $request): JsonResponse
    {
        $department = Department::create([...$request->validated(), 'is_active' => true]);

        return $this->resource($department)->response()->setStatusCode(201);
    }

    public function show(Department $department): DepartmentResource
    {
        return $this->resource($department);
    }

    public function update(UpdateDepartmentRequest $request, Department $department): DepartmentResource
    {
        $department->update($request->validated());

        return $this->resource($department);
    }

    /** Deletes an unused department, otherwise deactivates it. */
    public function destroy(Department $department): JsonResponse
    {
        $deleted = DB::transaction(function () use ($department): bool {
            $locked = Department::query()->lockForUpdate()->findOrFail($department->id);

            if ($locked->employees()->exists() || $locked->permits()->exists()) {
                $locked->update(['is_active' => false]);

                return false;
            }

            $locked->approvers()->detach();
            $locked->delete();

            return true;
        });

        return response()->json([
            'deleted' => $deleted,
            'message' => $deleted
                ? 'Departemen dihapus.'
                : 'Departemen sudah dipakai, sehingga hanya dinonaktifkan.',
        ]);
    }

    private function resource(Department $department): DepartmentResource
    {
        return new DepartmentResource($department->loadCount('employees')->load('approvers'));
    }
}
