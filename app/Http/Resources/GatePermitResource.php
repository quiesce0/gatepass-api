<?php

namespace App\Http\Resources;

use App\Models\GoodsItem;
use App\Models\Permit;
use App\Models\PermitAttachment;
use App\Services\GateService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Permit */
class GatePermitResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $gate = app(GateService::class);
        $logs = $this->resource->getRelation('gateLogs');
        $goods = $this->goodsPermit;

        return [
            'id' => $this->id,
            'permit_no' => $this->permit_no,
            'status' => $this->status,
            'purpose' => $this->purpose,
            'planned_out_at' => $this->planned_out_at?->format('Y-m-d H:i'),
            'planned_return_at' => $this->planned_return_at?->format('Y-m-d H:i'),
            'requester' => $this->requester?->only(['id', 'employee_number', 'full_name']),
            'department' => $this->department?->only(['id', 'name']),
            'goods' => $goods === null ? null : [
                'category' => $goods->category === null ? null : [
                    'name' => $goods->category->name,
                    'color' => $goods->category->custom_color ?? $goods->category->default_color,
                ],
                'ownership_status' => $goods->ownership_status,
                'vehicle_plate_no' => $goods->vehicle_plate_no,
                'vehicle_driver' => $goods->vehicle_driver,
            ],
            'items' => $this->items->map(fn (GoodsItem $item) => $item->only(['id', 'item_name', 'qty']))->values(),
            'attachments' => $this->attachments->map(fn (PermitAttachment $attachment) => [
                'id' => $attachment->id,
                'original_name' => $attachment->original_name,
                'url' => route('gate.attachment', ['permit' => $this->id, 'attachment' => $attachment->id], false),
            ])->values(),
            'logs' => $logs->map(fn (object $log) => [
                'direction' => $log->direction,
                'logged_at' => substr($log->logged_at, 0, 16),
                'officer' => $log->officer,
            ])->values(),
            'requires_return' => $gate->requiresReturn($this->resource),
            'gate' => $gate->state($this->resource, $logs),
            'verify_token' => $this->verify_token,
        ];
    }
}
