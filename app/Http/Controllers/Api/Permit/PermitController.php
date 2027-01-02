<?php

namespace App\Http\Controllers\Api\Permit;

use App\Enums\PermitStatus;
use App\Enums\PermitType;
use App\Http\Controllers\Controller;
use App\Http\Resources\PermitResource;
use App\Models\ApprovalStep;
use App\Models\GoodsCategory;
use App\Models\GoodsItem;
use App\Models\Permit;
use Illuminate\Http\JsonResponse;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\GoodsPermitService;
use App\Services\PermitAccess;
use App\Services\PermitService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PermitController extends Controller
{
    public function __construct(
        private readonly PermitAccess $access,
        private readonly PermitService $permits,
        private readonly ApprovalService $approvals,
    ) {}



    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(PermitStatus::class)],
            'permit_type' => ['nullable', Rule::enum(PermitType::class)],
            'scope' => ['nullable', Rule::in(['mine'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $permits = $this->access->visibleTo(Permit::query(), $request->user())
            ->with([
                'requester',
                'department',
                'creator.employee',
                'goodsPermit.category',
            ])
            ->when(
                $filters['q'] ?? null,
                function (Builder $query, string $search) {
                    $search = '%' . addcslashes($search, '%_\\') . '%';

                    $query->where(function (Builder $query) use ($search) {
                        $query
                            ->where('permit_no', 'like', $search)
                            ->orWhereHas(
                                'requester',
                                fn(Builder $requester) => $requester->where(
                                    'full_name',
                                    'like',
                                    $search,
                                ),
                            );
                    });
                },
            )
            ->when(
                $filters['status'] ?? null,
                fn(Builder $query, string $status) => $query->where('status', $status),
            )
            ->when(
                $filters['permit_type'] ?? null,
                fn(Builder $query, string $type) => $query->where('permit_type', $type),
            )
            ->when(
                $filters['scope'] ?? null,
                fn(Builder $query) => $query->where(
                    fn(Builder $own) => $own
                        ->where('requester_id', $request->user()->employee_id)
                        ->orWhere('created_by', $request->user()->id),
                ),
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 25));

        return PermitResource::collection($permits);
    }

    public function show(Request $request, string $permit): PermitResource
    {
        return $this->detail(
            $this->findVisible($request->user(), $permit),
            $request->user(),
        );
    }

    public function print(Request $request, string $permit): JsonResponse
    {
        $record = $this->findVisible($request->user(), $permit)->load([
            'requester',
            'department',
            'creator.employee',
            'goodsPermit.category',
            'items' => fn($query) => $query->orderBy('sort_order'),
            'approvalSteps' => fn($query) => $query->orderBy('step_no'),
            'approvalSteps.decider.employee',
        ]);

        $goods = $record->goodsPermit;

        return response()->json(['data' => [
            'permit_no' => $record->permit_no,
            'status' => $record->status,
            'purpose' => $record->purpose,
            'planned_out_at' => $record->planned_out_at?->format('Y-m-d H:i'),
            'planned_return_at' => $record->planned_return_at?->format('Y-m-d H:i'),
            'created_at' => $record->created_at?->format('Y-m-d H:i'),
            'created_by_name' => $record->creator?->employee?->full_name,
            'requires_return' => $record->planned_return_at !== null,
            'requester_name' => $record->requester?->full_name,
            'department_name' => $record->department?->name,
            'category_name' => $goods?->category?->name,
            'category_color' => $goods?->category?->custom_color ?: $goods?->category?->default_color,
            'vehicle_plate_no' => $goods?->vehicle_plate_no,
            'vehicle_driver' => $goods?->vehicle_driver,
            'items' => $record->items->map(fn(GoodsItem $item) => $item->only(['id', 'item_name', 'qty']))->values(),
            'approvals' => $record->approvalSteps->map(fn(ApprovalStep $step) => [
                'stage' => $step->stage,
                'status' => $step->status,
                'decided_by' => $step->decider?->employee?->full_name,
                'decided_at' => $step->decided_at?->format('Y-m-d H:i'),
            ])->values(),
            'requester_number' => $record->requester?->employee_number,
            'ownership_status' => $goods?->ownership_status,
            'borrow_note' => $goods?->borrow_note,
            'categories' => GoodsCategory::query()
                ->where(fn($query) => $query->where('is_active', true)->orWhere('id', $goods?->category_id))
                ->orderBy('sort_order')
                ->get()
                ->map(fn(GoodsCategory $category) => [
                    'name' => $category->name,
                    'description' => $category->description,
                    'selected' => $category->id === $goods?->category_id,
                ]),
            'logs' => [],
        ]]);
    }

    public function cancel(Request $request, string $permit): PermitResource
    {
        $cancelled = $this->permits->cancel(
            $this->findVisible($request->user(), $permit),
            $request->user(),
        );

        return $this->detail($cancelled, $request->user());
    }

    public function attachment(Request $request, string $permit, string $attachment): StreamedResponse
    {
        $file = $this->findVisible($request->user(), $permit)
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

    private function detail(Permit $permit, User $user): PermitResource
    {
        return (new PermitResource($permit->load(self::detailRelations())))
            ->additional(['decision' => $this->approvals->decisionFor($permit, $user)]);
    }

    private function findVisible(User $user, string $id): Permit
    {
        return $this->access->visibleTo(Permit::query(), $user)->findOrFail($id);
    }

    /** @return array<int|string, mixed> */
    public static function detailRelations(): array
    {
        return [
            'requester',
            'department',
            'creator.employee',
            'goodsPermit.category',
            'items' => fn($query) => $query->orderBy('sort_order'),
            'attachments',
            'approvalSteps' => fn($query) => $query->orderBy('step_no'),
            'approvalSteps.approvers',
            'approvalSteps.decider.employee',
        ];
    }
}
