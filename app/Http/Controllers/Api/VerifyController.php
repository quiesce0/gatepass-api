<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApprovalStep;
use App\Models\GoodsCategory;
use App\Models\GoodsItem;
use App\Models\Permit;
use App\Services\GateService;
use App\Services\PermitAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VerifyController extends Controller
{
    public function __construct(
        private readonly GateService $gate,
        private readonly PermitAccess $access,
    ) {}

    public function __invoke(Request $request, string $token): JsonResponse
    {
        $permit = Permit::query()
            ->where('verify_token', $token)
            ->with([
                'requester',
                'department',
                'creator.employee',
                'goodsPermit.category',
                'items' => fn ($query) => $query->orderBy('sort_order'),
                'approvalSteps' => fn ($query) => $query->orderBy('step_no'),
                'approvalSteps.decider.employee',
            ])
            ->firstOrFail();

        $this->gate->attachLogs([$permit]);

        $user = $request->user('sanctum');
        $goods = $permit->goodsPermit;

        return response()->json(['data' => [
            'permit_no' => $permit->permit_no,
            'status' => $permit->status,
            'purpose' => $permit->purpose,
            'planned_out_at' => $permit->planned_out_at?->format('Y-m-d H:i'),
            'planned_return_at' => $permit->planned_return_at?->format('Y-m-d H:i'),
            'created_at' => $permit->created_at?->format('Y-m-d H:i'),
            'created_by_name' => $permit->creator?->employee?->full_name,
            'requires_return' => $this->gate->requiresReturn($permit),
            'requester_name' => $permit->requester?->full_name,
            'department_name' => $permit->department?->name,
            'category_name' => $goods?->category?->name,
            'category_color' => $goods?->category?->custom_color ?: $goods?->category?->default_color,
            'vehicle_plate_no' => $goods?->vehicle_plate_no,
            'vehicle_driver' => $goods?->vehicle_driver,
            'items' => $permit->items->map(fn (GoodsItem $item) => $item->only(['id', 'item_name', 'qty']))->values(),
            'approvals' => $permit->approvalSteps->map(fn (ApprovalStep $step) => [
                'stage' => $step->stage,
                'status' => $step->status,
                'decided_by' => $step->decider?->employee?->full_name,
                'decided_at' => $step->decided_at?->format('Y-m-d H:i'),
            ])->values(),
            'requester_number' => $user !== null ? $permit->requester?->employee_number : null,
            'ownership_status' => $goods?->ownership_status,
            'borrow_note' => $goods?->borrow_note,
            'categories' => GoodsCategory::query()
                ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $goods?->category_id))
                ->orderBy('sort_order')
                ->get()
                ->map(fn (GoodsCategory $category) => [
                    'name' => $category->name,
                    'description' => $category->description,
                    'selected' => $category->id === $goods?->category_id,
                ]),
            'logs' => $permit->getRelation('gateLogs')->map(fn (object $log) => [
                'direction' => $log->direction,
                'logged_at' => substr($log->logged_at, 0, 16),
            ])->values(),
            'can_verify' => $user !== null
                && ! $user->must_change_password
                && $this->access->can($user, 'gate.verify'),
        ]]);
    }
}
