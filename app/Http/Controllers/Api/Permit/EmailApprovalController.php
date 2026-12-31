<?php

namespace App\Http\Controllers\Api\Permit;

use App\Http\Controllers\Controller;
use App\Models\ApprovalToken;
use App\Services\ApprovalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmailApprovalController extends Controller
{
    public function __construct(private readonly ApprovalService $approvals) {}

    public function show(string $token): JsonResponse
    {
        $record = ApprovalToken::with(['step.permit', 'user.employee'])->find(hash('sha256', $token));

        abort_if(
            ! $record || $record->expires_at->isPast() || ! $record->user || ! $record->step?->permit,
            404,
            'Link tidak berlaku atau sudah kedaluwarsa.',
        );

        $permit = $record->step->permit->load(['requester', 'department', 'items', 'goodsPermit.category']);
        $decision = ! $record->used_at ? $this->approvals->decisionFor($permit, $record->user) : null;
        $canDecide = $decision !== null && ! $decision['is_override'] && $decision['step_no'] === $record->step->step_no;

        return response()->json(['data' => [
            'permit_no' => $permit->permit_no,
            'permit_type' => $permit->permit_type,
            'permit_status' => $permit->status,
            'step_status' => $record->step->status,
            'can_decide' => $canDecide,
            'stage' => $record->step->stage,
            'approver_name' => $record->user->employee?->full_name,
            'requester_name' => $permit->requester?->full_name,
            'department' => $permit->department?->name,
            'purpose' => $permit->purpose,
            'planned_out_at' => $permit->planned_out_at,
            'planned_return_at' => $permit->planned_return_at,
            'category' => $permit->goodsPermit?->category?->name,
            'items' => $permit->items->sortBy('sort_order')->values()
                ->map(fn($item) => ['name' => $item->item_name, 'qty' => $item->qty]),
        ]]);
    }

    public function decide(Request $request, string $token): JsonResponse
    {
        $data = $request->validate(['action' => ['required', 'in:approve,reject']]);
        $record = $this->resolve($token);
        $approve = $data['action'] === 'approve';

        DB::transaction(function () use ($record, $request, $approve): void {
            $this->approvals->decide(
                $record->step->permit,
                $record->user,
                $record->step->step_no,
                $approve,
                $request->ip(),
            );

            ApprovalToken::where('step_id', $record->step_id)->update(['used_at' => now()]);
        });

        return response()->json([
            'message' => $approve ? 'Izin berhasil disetujui.' : 'Izin berhasil ditolak.',
        ]);
    }

    private function resolve(string $token): ApprovalToken
    {
        $record = ApprovalToken::with(['step.permit', 'user.employee'])->find(hash('sha256', $token));

        $valid = $record
            && ! $record->used_at
            && $record->expires_at->isFuture()
            && $record->user
            && $record->step?->permit;

        $decision = $valid ? $this->approvals->decisionFor($record->step->permit, $record->user) : null;

        abort_if(
            ! $decision || $decision['is_override'] || $decision['step_no'] !== $record->step->step_no,
            404,
            'Link tidak berlaku atau sudah dipakai.',
        );

        return $record;
    }
}
