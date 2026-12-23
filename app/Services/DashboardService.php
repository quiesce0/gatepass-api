<?php

namespace App\Services;

use App\Enums\ApprovalStage;
use App\Enums\ApprovalStatus;
use App\Enums\EmployeeLevel;
use App\Enums\PermitStatus;
use App\Models\Employee;
use App\Models\GoodsPermit;
use App\Models\Permit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    private const TREND_DAYS = 14;

    private const CATEGORY_LIMIT = 5;

    private const LIST_LIMIT = 5;

    public function __construct(private readonly PermitAccess $access) {}

    /**
     * Bagian yang tidak relevan untuk peran pengguna bernilai null.
     *
     * @return array<string, mixed>
     */
    public function build(User $user): array
    {
        return [
            'generated_at' => now()->toIso8601String(),
            'summary' => $this->summary($user),
            'approvals' => $this->approvals($user),
            'gate' => $this->gate($user),
            'attention' => $this->attention($user),
            'by_category' => $this->byCategory($user),
            'trend' => $this->trend($user),
            'recent' => $this->recent($user),
        ];
    }

    /**
     * Hitungan atas izin yang boleh dilihat pengguna (sama dengan daftar izin).
     *
     * @return array<string, int>
     */
    private function summary(User $user): array
    {
        $monthStart = now()->startOfMonth();

        $row = $this->access->visibleTo(Permit::query(), $user)
            ->toBase()
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) AS pending', [PermitStatus::Pending->value])
            ->selectRaw('COUNT(CASE WHEN created_at >= ? THEN 1 END) AS created_this_month', [$monthStart])
            ->selectRaw('COUNT(CASE WHEN status = ? AND created_at >= ? THEN 1 END) AS approved_this_month', [PermitStatus::Approved->value, $monthStart])
            ->selectRaw('COUNT(CASE WHEN status = ? AND created_at >= ? THEN 1 END) AS rejected_this_month', [PermitStatus::Rejected->value, $monthStart])
            ->selectRaw('COUNT(CASE WHEN status = ? AND created_at >= ? THEN 1 END) AS cancelled_this_month', [PermitStatus::Cancelled->value, $monthStart])
            ->selectRaw('COUNT(CASE WHEN status = ? AND planned_out_at BETWEEN ? AND ? THEN 1 END) AS approved_out_today', [PermitStatus::Approved->value, today(), today()->endOfDay()])
            ->first();

        return [
            'pending' => (int) $row->pending,
            'created_this_month' => (int) $row->created_this_month,
            'approved_this_month' => (int) $row->approved_this_month,
            'rejected_this_month' => (int) $row->rejected_this_month,
            'cancelled_this_month' => (int) $row->cancelled_this_month,
            'approved_out_today' => (int) $row->approved_out_today,
        ];
    }

    /**
     * Izin yang menunggu keputusan pengguna. Pemohon tidak pernah menghitung izinnya sendiri.
     * Admin dapat memutuskan semuanya (override); HR memakai permission approve_final.
     *
     * @return array{department: int, hr: int, total: int}
     */
    private function approvals(User $user): array
    {
        $employeeId = $user->employee_id;
        $isAdmin = $this->access->isAdmin($user);

        $waiting = fn (ApprovalStage $stage) => DB::table('approval_steps as s')
            ->join('permits as p', 'p.id', '=', 's.permit_id')
            ->whereNull('p.deleted_at')
            ->where('p.status', PermitStatus::Pending->value)
            ->where('s.status', ApprovalStatus::Pending->value)
            ->where('s.stage', $stage->value)
            ->where('p.requester_id', '<>', $employeeId);

        $department = $isAdmin
            ? $waiting(ApprovalStage::Department)->count()
            : $waiting(ApprovalStage::Department)
                ->whereExists(fn ($query) => $query
                    ->select(DB::raw(1))
                    ->from('approval_step_approvers as a')
                    ->whereColumn('a.step_id', 's.id')
                    ->where('a.employee_id', $employeeId))
                ->count();

        $hr = $this->access->can($user, 'permit.approve_final')
            ? $waiting(ApprovalStage::Hr)->count()
            : 0;

        return ['department' => $department, 'hr' => $hr, 'total' => $department + $hr];
    }

    /**
     * Untuk petugas gerbang dan pemegang view_all; mencakup semua izin, bukan hanya yang dimiliki.
     *
     * @return array<string, mixed>|null
     */
    private function gate(User $user): ?array
    {
        $allowed = $this->access->can($user, 'gate.verify')
            || $this->access->can($user, 'gate.view_log')
            || $this->access->can($user, 'permit.view_all');

        if (! $allowed) {
            return null;
        }

        $logged = fn (string $direction) => fn ($query) => $query
            ->select(DB::raw(1))
            ->from('gate_logs')
            ->whereColumn('gate_logs.permit_id', 'permits.id')
            ->where('gate_logs.direction', $direction);

        $approved = fn (): Builder => Permit::query()->where('status', PermitStatus::Approved->value);

        $outside = fn (): Builder => $approved()
            ->whereExists($logged('OUT'))
            ->whereNotExists($logged('IN'));

        return [
            'expected_out_today' => $approved()
                ->whereBetween('planned_out_at', [today(), today()->endOfDay()])
                ->whereNotExists($logged('OUT'))
                ->count(),
            'outside_now' => $outside()->count(),
            'overdue_return' => $outside()
                ->whereNotNull('planned_return_at')
                ->where('planned_return_at', '<', now())
                ->count(),
            'outside_list' => $outside()
                ->with('requester')
                ->orderByRaw('planned_return_at IS NULL')
                ->orderBy('planned_return_at')
                ->limit(self::LIST_LIMIT)
                ->get()
                ->map(fn (Permit $permit): array => [
                    'id' => $permit->id,
                    'permit_no' => $permit->permit_no,
                    'requester' => $permit->requester?->full_name,
                    'planned_return_at' => $permit->planned_return_at?->format('Y-m-d H:i'),
                    'is_overdue' => $permit->planned_return_at !== null && $permit->planned_return_at->isPast(),
                ])
                ->all(),
        ];
    }

    /**
     * Data yang perlu dibereskan admin atau HR.
     *
     * @return array{employees_without_approver: int|null, override_needed: int|null}|null
     */
    private function attention(User $user): ?array
    {
        $manageEmployees = $this->access->can($user, 'employee.manage');
        $isAdmin = $this->access->isAdmin($user);

        if (! $manageEmployees && ! $isAdmin) {
            return null;
        }

        return [
            // Sama dengan syarat pengajuan: atasan harus aktif, bukan sekadar ada.
            'employees_without_approver' => $manageEmployees
                ? Employee::query()
                    ->where('is_active', true)
                    ->where('level', '<>', EmployeeLevel::MANAGER->value)
                    ->where('self_approve', false)
                    ->whereNotExists(fn ($query) => $query
                        ->select(DB::raw(1))
                        ->from('employee_approvers as ea')
                        ->join('employees as a', 'a.id', '=', 'ea.approver_id')
                        ->whereColumn('ea.employee_id', 'employees.id')
                        ->where('a.is_active', true)
                        ->whereNull('a.deleted_at'))
                    ->count()
                : null,

            // Tahap atasan tanpa penerima di snapshot hanya dapat diselesaikan lewat override admin.
            'override_needed' => $isAdmin
                ? DB::table('approval_steps as s')
                    ->join('permits as p', 'p.id', '=', 's.permit_id')
                    ->whereNull('p.deleted_at')
                    ->where('p.status', PermitStatus::Pending->value)
                    ->where('s.status', ApprovalStatus::Pending->value)
                    ->where('s.stage', ApprovalStage::Department->value)
                    ->whereNotExists(fn ($query) => $query
                        ->select(DB::raw(1))
                        ->from('approval_step_approvers as a')
                        ->whereColumn('a.step_id', 's.id'))
                    ->count()
                : null,
        ];
    }

    /**
     * Izin barang bulan ini per kategori (lima teratas).
     *
     * @return list<array{id: string, name: string, color: string, total: int}>
     */
    private function byCategory(User $user): array
    {
        return DB::table('permits as p')
            ->join('goods_permits as g', 'g.permit_id', '=', 'p.id')
            ->join('goods_categories as c', 'c.id', '=', 'g.category_id')
            ->whereNull('p.deleted_at')
            ->where('p.created_at', '>=', now()->startOfMonth())
            ->whereIn('p.id', $this->access->visibleTo(Permit::query(), $user)->select('permits.id'))
            ->groupBy('c.id', 'c.name', 'c.default_color', 'c.custom_color')
            ->orderByDesc('total')
            ->orderBy('c.name')
            ->limit(self::CATEGORY_LIMIT)
            ->get(['c.id', 'c.name', 'c.default_color', 'c.custom_color', DB::raw('COUNT(*) AS total')])
            ->map(fn (object $row): array => [
                'id' => $row->id,
                'name' => $row->name,
                'color' => $row->custom_color ?? $row->default_color,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    /**
     * Izin yang dibuat per hari selama 14 hari terakhir; hari tanpa izin bernilai 0.
     *
     * @return list<array{date: string, total: int}>
     */
    private function trend(User $user): array
    {
        $from = today()->subDays(self::TREND_DAYS - 1);

        $counts = $this->access->visibleTo(Permit::query(), $user)
            ->toBase()
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) AS day, COUNT(*) AS total')
            ->groupBy('day')
            ->pluck('total', 'day');

        return collect(range(0, self::TREND_DAYS - 1))
            ->map(function (int $offset) use ($from, $counts): array {
                $date = $from->copy()->addDays($offset)->toDateString();

                return ['date' => $date, 'total' => (int) ($counts[$date] ?? 0)];
            })
            ->all();
    }

    /** @return list<array<string, mixed>> */
    private function recent(User $user): array
    {
        return $this->access->visibleTo(Permit::query(), $user)
            ->with(['requester', 'goodsPermit.category'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::LIST_LIMIT)
            ->get()
            ->map(function (Permit $permit): array {
                /** @var GoodsPermit|null $goods */
                $goods = $permit->goodsPermit;
                $category = $goods?->category;

                return [
                    'id' => $permit->id,
                    'permit_no' => $permit->permit_no,
                    'status' => $permit->status,
                    'requester' => $permit->requester?->full_name,
                    'category' => $category ? [
                        'name' => $category->name,
                        'color' => $category->custom_color ?? $category->default_color,
                    ] : null,
                    'planned_out_at' => $permit->planned_out_at?->format('Y-m-d H:i'),
                    'created_at' => $permit->created_at?->toIso8601String(),
                ];
            })
            ->all();
    }
}
