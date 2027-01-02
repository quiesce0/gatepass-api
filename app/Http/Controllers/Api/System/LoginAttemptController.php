<?php

namespace App\Http\Controllers\Api\System;

use App\Http\Controllers\Controller;
use App\Http\Resources\LoginAttemptResource;
use App\Models\LoginAttempt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LoginAttemptController extends Controller
{
    /**
     * List login attempts with totals over the same filtered set.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = $this->filteredQuery($request);
        $sorted = $this->applySort(clone $query, $request->input('sort'));

        $paginated = $sorted
            ->with('user.employee:id,full_name')
            ->paginate($request->integer('per_page', 25));

        return LoginAttemptResource::collection($paginated)
            ->additional(['summary' => $this->summary($query)]);
    }

    /**
     * Stream CSV export of filtered login attempts.
     */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->applySort(
            $this->filteredQuery($request)->with('user.employee:id,full_name'),
            $request->input('sort'),
        );

        $filename = 'percobaan-login-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Waktu',
                'NIK / Identifier',
                'Nama Karyawan',
                'Status',
                'Alasan Gagal',
                'IP Address',
                'User Agent',
            ]);

            $query->chunk(200, function ($rows) use ($out): void {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->attempted_at?->format('Y-m-d H:i:s'),
                        $row->identifier,
                        $row->user?->employee?->full_name ?? '',
                        $row->is_success ? 'Berhasil' : 'Gagal',
                        $row->failure_reason ?? '',
                        $row->ip_address,
                        $row->user_agent ?? '',
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * @return Builder<LoginAttempt>
     */
    private function filteredQuery(Request $request): Builder
    {
        $request->validate([
            'per_page' => ['integer', 'min:1', 'max:100'],
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:success,failed'],
            'failure_reason' => ['nullable', 'in:invalid_credentials,inactive_account,user_not_found'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'sort' => ['nullable', 'in:newest,oldest,identifier_asc,identifier_desc'],
        ]);

        $search = $request->string('q')->trim()->toString();

        return LoginAttempt::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';

                $query->where(fn (Builder $match) => $match
                    ->where('identifier', 'like', $like)
                    ->orWhere('ip_address', 'like', $like));
            })
            ->when($request->input('status'), fn (Builder $query, string $status) => $query->where('is_success', $status === 'success'))
            ->when($request->input('failure_reason'), fn (Builder $query, string $reason) => $query->where('failure_reason', $reason))
            ->when($request->date('from'), fn (Builder $query, $from) => $query->where('attempted_at', '>=', $from->startOfDay()))
            ->when($request->date('to'), fn (Builder $query, $to) => $query->where('attempted_at', '<=', $to->endOfDay()));
    }

    /**
     * @param  Builder<LoginAttempt>  $query
     * @return Builder<LoginAttempt>
     */
    private function applySort(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'oldest' => $query->oldest('attempted_at')->oldest('id'),
            'identifier_asc' => $query->orderBy('identifier')->latest('attempted_at')->latest('id'),
            'identifier_desc' => $query->orderByDesc('identifier')->latest('attempted_at')->latest('id'),
            default => $query->latest('attempted_at')->latest('id'),
        };
    }

    /**
     * @param  Builder<LoginAttempt>  $query
     * @return array{total: int, success: int, failed: int, unique_users: int}
     */
    private function summary(Builder $query): array
    {
        $row = $query
            ->toBase()
            ->selectRaw(
                'COUNT(*) AS total,
                SUM(CASE WHEN is_success = 1 THEN 1 ELSE 0 END) AS success,
                SUM(CASE WHEN is_success = 0 THEN 1 ELSE 0 END) AS failed,
                COUNT(DISTINCT user_id) AS unique_users',
            )
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'success' => (int) ($row->success ?? 0),
            'failed' => (int) ($row->failed ?? 0),
            'unique_users' => (int) ($row->unique_users ?? 0),
        ];
    }
}
