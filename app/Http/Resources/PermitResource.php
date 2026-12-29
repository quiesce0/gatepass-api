<?php

namespace App\Http\Resources;

use App\Enums\PermitStatus;
use App\Models\ApprovalStep;
use App\Models\Employee;
use App\Models\GoodsItem;
use App\Models\Permit;
use App\Models\PermitAttachment;
use App\Services\PermitAccess;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Permit */
class PermitResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'permit_no' => $this->permit_no,
            'permit_type' => $this->permit_type,
            'status' => $this->status,
            'purpose' => $this->purpose,
            'planned_out_at' => $this->planned_out_at?->format('Y-m-d H:i'),
            'planned_return_at' => $this->planned_return_at?->format('Y-m-d H:i'),
            'created_at' => $this->created_at?->toIso8601String(),
            'requester' => $this->whenLoaded('requester', fn () => $this->requester?->only(['id', 'employee_number', 'full_name'])),
            'department' => $this->whenLoaded('department', fn () => $this->department?->only(['id', 'name'])),
            'created_by' => $this->whenLoaded('creator', fn () => [
                'id' => $this->creator?->id,
                'employee_id' => $this->creator?->employee_id,
                'full_name' => $this->creator?->employee?->full_name,
            ]),
            'goods' => $this->whenLoaded('goodsPermit', fn () => [
                'category' => $this->goodsPermit->relationLoaded('category') && $this->goodsPermit->category !== null
                    ? [
                        'id' => $this->goodsPermit->category->id,
                        'name' => $this->goodsPermit->category->name,
                        'color' => $this->goodsPermit->category->custom_color ?? $this->goodsPermit->category->default_color,
                        'requires_vehicle' => $this->goodsPermit->category->requires_vehicle,
                    ]
                    : null,
                'ownership_status' => $this->goodsPermit->ownership_status,
                'borrow_note' => $this->goodsPermit->borrow_note,
                'vehicle_plate_no' => $this->goodsPermit->vehicle_plate_no,
                'vehicle_driver' => $this->goodsPermit->vehicle_driver,
                'items_count' => $this->whenCounted('items'),
            ]),
            'items' => $this->whenLoaded('items', fn () => $this->items
                ->map(fn (GoodsItem $item) => $item->only(['id', 'item_name', 'qty']))
                ->values()),
            'attachments' => $this->whenLoaded('attachments', fn () => $this->attachments
                ->map(fn (PermitAttachment $attachment) => [
                    'id' => $attachment->id,
                    'original_name' => $attachment->original_name,
                    'mime' => $attachment->mime,
                    'size_bytes' => $attachment->size_bytes,
                    'url' => route('permits.attachment', ['permit' => $this->id, 'attachment' => $attachment->id], false),
                ])
                ->values()),
            'approval_steps' => $this->whenLoaded('approvalSteps', fn () => $this->approvalSteps
                ->map(fn (ApprovalStep $step) => [
                    'step_no' => $step->step_no,
                    'stage' => $step->stage,
                    'status' => $step->status,
                    'note' => $step->note,
                    'is_override' => $step->is_override,
                    'decided_at' => $step->decided_at?->toIso8601String(),
                    'decided_by' => $step->relationLoaded('decider') ? $step->decider?->employee?->full_name : null,
                    'approvers' => $step->relationLoaded('approvers')
                        ? $step->approvers->map(fn (Employee $approver) => $approver->only(['id', 'employee_number', 'full_name']))->values()
                        : [],
                ])
                ->values()),
            'can_cancel' => $this->when(
                $request->user() !== null,
                fn () => app(PermitAccess::class)->canCancel($request->user(), $this->resource),
            ),
            'verify_token' => $this->when($this->status === PermitStatus::Approved, fn () => $this->verify_token),
        ];
    }
}
