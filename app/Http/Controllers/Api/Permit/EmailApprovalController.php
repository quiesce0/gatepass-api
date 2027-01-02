<?php

namespace App\Http\Controllers\Api\Permit;

use App\Http\Controllers\Controller;
use App\Models\ApprovalStep;
use App\Models\ApprovalToken;
use App\Models\PermitAttachment;
use App\Services\ApprovalService;
use App\Services\GoodsPermitService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        $permit = $record->step->permit->load([
            'requester',
            'department',
            'items',
            'attachments',
            'goodsPermit.category',
            'approvalSteps' => fn($query) => $query->orderBy('step_no'),
            'approvalSteps.decider.employee',
        ]);
        $decision = ! $record->used_at ? $this->approvals->decisionFor($permit, $record->user) : null;
        $canDecide = $decision !== null && ! $decision['is_override'] && $decision['step_no'] === $record->step->step_no;
        $category = $permit->goodsPermit?->category;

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
            'category' => $category?->name,
            'category_color' => $category?->custom_color ?: $category?->default_color,
            'items' => $permit->items->sortBy('sort_order')->values()
                ->map(fn($item) => ['name' => $item->item_name, 'qty' => $item->qty]),
            'attachments' => $permit->attachments->map(fn(PermitAttachment $attachment) => [
                'id' => $attachment->id,
                'original_name' => $attachment->original_name,
                'mime' => $attachment->mime,
                'size_bytes' => $attachment->size_bytes,
                'url' => route('decide.attachment', ['token' => $token, 'attachment' => $attachment->id], false),
            ])->values(),
            'approvals' => $permit->approvalSteps->map(fn(ApprovalStep $step) => [
                'step_no' => $step->step_no,
                'stage' => $step->stage,
                'status' => $step->status,
                'decided_by' => $step->decider?->employee?->full_name,
                'decided_at' => $step->decided_at?->format('Y-m-d H:i'),
            ])->values(),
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

    public function attachment(string $token, string $attachment): StreamedResponse
    {
        $record = ApprovalToken::with('step.permit')->find(hash('sha256', $token));

        abort_if(
            ! $record || $record->expires_at->isPast() || ! $record->step?->permit,
            404,
            'Link tidak berlaku atau sudah kedaluwarsa.',
        );

        $file = $record->step->permit
            ->attachments()
            ->whereKey($attachment)
            ->firstOrFail();

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(GoodsPermitService::DISK);

        abort_unless($disk->exists($file->path), 404);

        return $disk->response($file->path, $file->original_name, [
            'Content-Type' => $file->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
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
