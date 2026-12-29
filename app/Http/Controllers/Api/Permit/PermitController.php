<?php

namespace App\Http\Controllers\Api\Permit;

use App\Enums\PermitStatus;
use App\Enums\PermitType;
use App\Http\Controllers\Controller;
use App\Http\Resources\PermitResource;
use App\Models\Permit;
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
            'per_page' => ['integer', 'min:1', 'max:100'],
        ]);

        $permits = $this->access->visibleTo(Permit::query(), $request->user())
            ->with(['requester', 'department', 'creator.employee', 'goodsPermit.category'])
            ->when($filters['q'] ?? null, fn (Builder $query, string $search) => $query->where('permit_no', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['permit_type'] ?? null, fn (Builder $query, string $type) => $query->where('permit_type', $type))
            ->when($filters['scope'] ?? null, fn (Builder $query) => $query->where(
                fn (Builder $own) => $own
                    ->where('requester_id', $request->user()->employee_id)
                    ->orWhere('created_by', $request->user()->id),
            ))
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
            'items' => fn ($query) => $query->orderBy('sort_order'),
            'attachments',
            'approvalSteps' => fn ($query) => $query->orderBy('step_no'),
            'approvalSteps.approvers',
            'approvalSteps.decider.employee',
        ];
    }
}
