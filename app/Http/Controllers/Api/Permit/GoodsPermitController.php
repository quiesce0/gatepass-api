<?php

namespace App\Http\Controllers\Api\Permit;

use App\Http\Controllers\Controller;
use App\Http\Requests\Permit\StoreGoodsPermitRequest;
use App\Http\Resources\PermitResource;
use App\Models\Employee;
use App\Models\GoodsCategory;
use App\Services\ApprovalPlanner;
use App\Services\GoodsPermitService;
use App\Services\PermitAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class GoodsPermitController extends Controller
{
    public function __construct(
        private readonly GoodsPermitService $permits,
        private readonly ApprovalPlanner $planner,
        private readonly PermitAccess $access,
    ) {}

    public function options(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'default_requester_id' => $user->employee_id,
                'requesters' => $this->access->requesterQuery($user)
                    ->with('department:id,name')
                    ->orderBy('full_name')
                    ->get()
                    ->map(fn (Employee $employee): array => [
                        'id' => $employee->id,
                        'employee_number' => $employee->employee_number,
                        'full_name' => $employee->full_name,
                        'level' => $employee->level,
                        'department' => $employee->department?->only(['id', 'name']),
                    ]),
                'categories' => GoodsCategory::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get()
                    ->map(fn (GoodsCategory $category): array => [
                        'id' => $category->id,
                        'name' => $category->name,
                        'description' => $category->description,
                        'color' => $category->custom_color ?? $category->default_color,
                        'requires_vehicle' => $category->requires_vehicle,
                    ]),
            ],
        ]);
    }

    /** Pratinjau tahap persetujuan; memakai perencana yang sama dengan pengajuan. */
    public function approvalFlow(Request $request): JsonResponse
    {
        $validated = $request->validate(['requester_id' => ['required', 'uuid']]);

        $requester = Employee::query()->find($validated['requester_id']);

        if ($requester === null || ! $requester->is_active) {
            throw ValidationException::withMessages(['requester_id' => ['Pemohon tidak ditemukan atau tidak aktif.']]);
        }

        $this->access->assertCanSubmitFor($request->user(), $requester);

        $steps = array_map(fn (array $step): array => [
            'step_no' => $step['step_no'],
            'stage' => $step['stage'],
            'status' => $step['status'],
            'note' => $step['note'],
            'approvers' => $step['approvers']
                ->map(fn (Employee $approver): array => $approver->only(['id', 'employee_number', 'full_name']))
                ->values(),
        ], $this->planner->plan($requester, $request->user()));

        return response()->json(['data' => $steps]);
    }

    public function store(StoreGoodsPermitRequest $request): JsonResponse
    {
        $permit = $this->permits->submit(
            $request->user(),
            $request->safe()->except('photos'),
            $request->file('photos', []),
        );

        $permit->load(PermitController::detailRelations());

        return (new PermitResource($permit))->response()->setStatusCode(201);
    }
}
