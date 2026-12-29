<?php

namespace App\Services;

use App\Enums\OwnershipStatus;
use App\Enums\PermitStatus;
use App\Models\Permit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GateService
{
    public const OUT = 'OUT';

    public const IN = 'IN';

    /** @return Builder<Permit> Disetujui, dijadwalkan hari ini, belum keluar. */
    public function expected(): Builder
    {
        return Permit::query()
            ->where('status', PermitStatus::Approved->value)
            ->whereDate('planned_out_at', today())
            ->whereNotExists($this->logExists(self::OUT));
    }

    /** @return Builder<Permit> Sudah keluar, wajib kembali, belum kembali. */
    public function outside(): Builder
    {
        return Permit::query()
            ->where('status', PermitStatus::Approved->value)
            ->whereExists($this->logExists(self::OUT))
            ->whereNotExists($this->logExists(self::IN))
            ->where(fn (Builder $required) => $required
                ->whereNotNull('planned_return_at')
                ->orWhereHas('goodsPermit', fn (Builder $goods) => $goods->where('ownership_status', OwnershipStatus::Borrowed->value)));
    }

    /** @param iterable<Permit> $permits */
    public function attachLogs(iterable $permits): void
    {
        $permits = collect($permits);

        $logs = DB::table('gate_logs as g')
            ->join('users as u', 'u.id', '=', 'g.officer_id')
            ->leftJoin('employees as e', 'e.id', '=', 'u.employee_id')
            ->whereIn('g.permit_id', $permits->pluck('id'))
            ->orderBy('g.logged_at')
            ->get(['g.permit_id', 'g.direction', 'g.logged_at', 'e.full_name as officer'])
            ->groupBy('permit_id');

        $permits->each(fn (Permit $permit) => $permit->setRelation('gateLogs', $logs->get($permit->id, collect())));
    }

    public function requiresReturn(Permit $permit): bool
    {
        return $permit->planned_return_at !== null
            || $permit->goodsPermit?->ownership_status === OwnershipStatus::Borrowed;
    }

    /**
     * Tindakan yang boleh dilakukan di gerbang beserta alasannya bila tidak ada.
     *
     * @param  Collection<int, object>  $logs
     * @return array{action: ?string, message: ?string}
     */
    public function state(Permit $permit, Collection $logs): array
    {
        if ($logs->contains('direction', self::IN)) {
            return $this->result(null, 'Sudah keluar dan sudah kembali.');
        }

        if ($logs->contains('direction', self::OUT)) {
            return $this->requiresReturn($permit)
                ? $this->result(self::IN)
                : $this->result(null, 'Sudah keluar, tidak perlu dicatat kembali.');
        }

        return match (true) {
            $permit->status === PermitStatus::Pending => $this->result(null, 'Belum disetujui.'),
            $permit->status === PermitStatus::Rejected => $this->result(null, 'Izin ditolak.'),
            $permit->status === PermitStatus::Cancelled => $this->result(null, 'Izin dibatalkan.'),
            $permit->planned_out_at->lt(today()) => $this->result(null, 'Sudah lewat tanggal keluar.'),
            $permit->planned_out_at->gt(today()->endOfDay()) => $this->result(null, 'Belum tanggal keluar.'),
            default => $this->result(self::OUT),
        };
    }

    public function record(Permit $permit, string $direction, User $officer): Permit
    {
        return DB::transaction(function () use ($permit, $direction, $officer): Permit {
            $locked = Permit::query()->with('goodsPermit')->lockForUpdate()->findOrFail($permit->id);

            $this->attachLogs([$locked]);
            $state = $this->state($locked, $locked->getRelation('gateLogs'));

            if ($state['action'] !== $direction) {
                throw ValidationException::withMessages([
                    'permit' => [$state['message'] ?? 'Status gerbang sudah berubah, muat ulang halaman.'],
                ]);
            }

            DB::table('gate_logs')->insert([
                'id' => (string) Str::uuid7(),
                'permit_id' => $locked->id,
                'direction' => $direction,
                'officer_id' => $officer->id,
                'logged_at' => now(),
            ]);

            return $locked;
        });
    }

    private function logExists(string $direction): \Closure
    {
        return fn ($query) => $query
            ->select(DB::raw(1))
            ->from('gate_logs')
            ->whereColumn('gate_logs.permit_id', 'permits.id')
            ->where('gate_logs.direction', $direction);
    }

    /** @return array{action: ?string, message: ?string} */
    private function result(?string $action, ?string $message = null): array
    {
        return ['action' => $action, 'message' => $message];
    }
}
