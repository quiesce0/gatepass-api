<?php

namespace App\Http\Controllers\Api\Permit;

use App\Enums\ApprovalStatus;
use App\Enums\PermitStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Permit\DecideApprovalRequest;
use App\Http\Resources\PermitResource;
use App\Jobs\SendApprovalRequestEmailJob;
use App\Models\Permit;
use App\Services\ApprovalService;
use App\Services\PermitAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ApprovalController extends Controller
{
    public function __construct(
        private readonly ApprovalService $approvals,
        private readonly PermitAccess $access,
    ) {}

    public function resendEmail(Permit $permit): JsonResponse
    {
        if ($permit->status !== PermitStatus::Pending) {
            return response()->json([
                'message' => 'Izin ini sudah tidak menunggu persetujuan.',
            ], 422);
        }

        $step = $permit->approvalSteps()
            ->where('status', ApprovalStatus::Pending->value)
            ->first();

        if ($step === null) {
            return response()->json([
                'message' => 'Tidak ada tahap persetujuan yang sedang menunggu.',
            ], 422);
        }

        SendApprovalRequestEmailJob::dispatch($step->id);

        return response()->json([
            'message' => 'Email permintaan persetujuan sedang dikirim ulang.',
        ]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['integer', 'min:1', 'max:100'],
        ]);

        $user = $request->user();

        $permits = $this->approvals->inbox($user)
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';

                $query->where(fn (Builder $match) => $match
                    ->where('permit_no', 'like', $like)
                    ->orWhereHas('requester', fn (Builder $requester) => $requester
                        ->where(fn (Builder $name) => $name
                            ->where('full_name', 'like', $like)
                            ->orWhere('employee_number', 'like', $like))));
            })
            ->with(['requester', 'department', 'goodsPermit.category'])
            ->withCount('items')
            ->orderBy('planned_out_at')
            ->orderBy('id')
            ->paginate($request->integer('per_page', 25));

        $decisions = $permits->getCollection()->mapWithKeys(
            fn (Permit $permit): array => [$permit->id => $this->approvals->decisionFor($permit, $user)],
        );

        return PermitResource::collection($permits)->additional(['decisions' => $decisions]);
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
            $request->ip(),
        );

        return (new PermitResource($decided->load(PermitController::detailRelations())))
            ->additional(['decision' => $this->approvals->decisionFor($decided, $user)]);
    }
}
