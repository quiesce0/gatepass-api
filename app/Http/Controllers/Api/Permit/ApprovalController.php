<?php

namespace App\Http\Controllers\Api\Permit;

use App\Http\Controllers\Controller;
use App\Http\Requests\Permit\DecideApprovalRequest;
use App\Http\Resources\PermitResource;
use App\Models\Permit;
use App\Services\ApprovalService;
use App\Services\PermitAccess;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class ApprovalController extends Controller
{
    public function __construct(
        private readonly ApprovalService $approvals,
        private readonly PermitAccess $access,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'scope' => ['nullable', Rule::in(['mine', 'override'])],
            'per_page' => ['integer', 'min:1', 'max:100'],
        ]);

        $override = ($filters['scope'] ?? 'mine') === 'override';

        abort_if($override && ! $this->access->can($request->user(), 'permit.override'), 403);

        return PermitResource::collection(
            $this->approvals->inbox($request->user(), $override)
                ->with(['requester', 'department', 'goodsPermit.category'])
                ->orderBy('planned_out_at')
                ->orderBy('id')
                ->paginate($request->integer('per_page', 25))
        );
    }

    public function approve(DecideApprovalRequest $request, string $permit): PermitResource
    {
        return $this->decide($request, $permit, true);
    }

    public function reject(DecideApprovalRequest $request, string $permit): PermitResource
    {
        return $this->decide($request, $permit, false);
    }

    private function decide(DecideApprovalRequest $request, string $id, bool $approve): PermitResource
    {
        $user = $request->user();

        $decided = $this->approvals->decide(
            $this->access->visibleTo(Permit::query(), $user)->findOrFail($id),
            $user,
            $request->integer('step_no'),
            $approve,
            $request->validated('note'),
            $request->ip(),
        );

        return (new PermitResource($decided->load(PermitController::detailRelations())))
            ->additional(['decision' => $this->approvals->decisionFor($decided, $user)]);
    }
}
