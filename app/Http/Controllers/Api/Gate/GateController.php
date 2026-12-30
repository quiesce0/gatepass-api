<?php

namespace App\Http\Controllers\Api\Gate;

use App\Http\Controllers\Controller;
use App\Http\Resources\GatePermitResource;
use App\Models\Permit;
use App\Services\GateService;
use App\Services\GoodsPermitService;
use App\Services\PermitAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GateController extends Controller
{
    private const RELATIONS = ['requester', 'department', 'goodsPermit.category', 'items', 'attachments'];

    public function __construct(
        private readonly GateService $gate,
        private readonly PermitAccess $access,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorizeGate($request);

        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['expected', 'outside'])],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['integer', 'min:1', 'max:100'],
        ]);

        $outside = ($filters['tab'] ?? 'expected') === 'outside';
        $query = $outside ? $this->gate->outside() : $this->gate->expected();

        $permits = $query
            ->with(self::RELATIONS)
            ->when($filters['q'] ?? null, function (Builder $search, string $term): void {
                $like = '%'.addcslashes($term, '%_\\').'%';

                $search->where(fn (Builder $match) => $match
                    ->where('permit_no', 'like', $like)
                    ->orWhereHas('requester', fn (Builder $requester) => $requester
                        ->where(fn (Builder $name) => $name
                            ->where('full_name', 'like', $like)
                            ->orWhere('employee_number', 'like', $like))));
            })
            ->orderBy($outside ? 'planned_return_at' : 'planned_out_at')
            ->orderBy('id')
            ->paginate($request->integer('per_page', 25));

        $this->gate->attachLogs($permits->items());

        return GatePermitResource::collection($permits);
    }

    /** Cari berdasarkan nomor izin atau token dari QR. */
    public function lookup(Request $request): GatePermitResource
    {
        $this->authorizeGate($request);

        $code = trim($request->validate(['code' => ['required', 'string', 'max:100']])['code']);

        $permit = Permit::query()
            ->where(fn (Builder $match) => $match->where('permit_no', $code)->orWhere('verify_token', $code))
            ->firstOrFail();

        return $this->detail($permit);
    }

    public function out(Request $request, string $permit): GatePermitResource
    {
        return $this->record($request, $permit, GateService::OUT);
    }

    public function in(Request $request, string $permit): GatePermitResource
    {
        return $this->record($request, $permit, GateService::IN);
    }

    public function attachment(Request $request, string $permit, string $attachment): StreamedResponse
    {
        $this->authorizeGate($request);

        $file = Permit::query()->findOrFail($permit)->attachments()->whereKey($attachment)->firstOrFail();

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(GoodsPermitService::DISK);

        abort_unless($disk->exists($file->path), 404);

        return $disk->response($file->path, $file->original_name, [
            'Content-Type' => $file->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function record(Request $request, string $id, string $direction): GatePermitResource
    {
        $this->authorizeGate($request);

        $permit = $this->gate->record(Permit::query()->findOrFail($id), $direction, $request->user());

        return $this->detail($permit);
    }

    private function detail(Permit $permit): GatePermitResource
    {
        $permit->load(self::RELATIONS);
        $this->gate->attachLogs([$permit]);

        return new GatePermitResource($permit);
    }

    private function authorizeGate(Request $request): void
    {
        abort_unless($this->access->can($request->user(), 'gate.verify'), 403);
    }
}
