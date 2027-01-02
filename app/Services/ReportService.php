<?php

namespace App\Services;

use App\Enums\ApprovalStage;
use App\Enums\ApprovalStatus;
use App\Enums\OwnershipStatus;
use App\Enums\PermitStatus;
use App\Enums\PermitType;
use App\Models\Permit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    /**
     * Summary KPI for goods permits matching filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function summary(array $filters): array
    {
        $row = $this->baseQuery($filters)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS pending', [PermitStatus::Pending->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS approved', [PermitStatus::Approved->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS rejected', [PermitStatus::Rejected->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS cancelled', [PermitStatus::Cancelled->value])
            ->selectRaw('COUNT(CASE WHEN '.$this->outSql().' THEN 1 END) AS out_count')
            ->selectRaw('COUNT(CASE WHEN '.$this->inSql().' THEN 1 END) AS returned_count')
            ->selectRaw('COUNT(CASE WHEN '.$this->outstandingSql().' THEN 1 END) AS outstanding_count')
            ->selectRaw('COUNT(CASE WHEN '.$this->overdueSql().' THEN 1 END) AS overdue_count', [now()])
            ->first();

        $itemsCount = DB::table('goods_items as gi')
            ->whereIn('gi.permit_id', $this->baseQuery($filters)->select('p.id'))
            ->count();

        return [
            'range' => $this->rangeMeta($filters),
            'total_permits' => (int) $row->total,
            'pending' => (int) $row->pending,
            'approved' => (int) $row->approved,
            'rejected' => (int) $row->rejected,
            'cancelled' => (int) $row->cancelled,
            'total_items' => $itemsCount,
            'out_count' => (int) $row->out_count,
            'returned_count' => (int) $row->returned_count,
            'outstanding_count' => (int) $row->outstanding_count,
            'overdue_count' => (int) $row->overdue_count,
        ];
    }

    /**
     * Report grouped by requester employee.
     *
     * @param  array<string, mixed>  $filters
     */
    public function byEmployee(array $filters): LengthAwarePaginator
    {
        $sortColumn = match ($filters['sort']) {
            'approved' => 'approved',
            'rejected' => 'rejected',
            'pending' => 'pending',
            'cancelled' => 'cancelled',
            'outstanding' => 'outstanding_count',
            'overdue' => 'overdue_count',
            'name' => 'e.full_name',
            default => 'total',
        };

        $query = $this->baseQuery($filters)
            ->join('employees as e', 'e.id', '=', 'p.requester_id')
            ->leftJoin('departments as d', 'd.id', '=', 'p.department_id')
            ->groupBy('e.id', 'e.employee_number', 'e.full_name', 'd.name')
            ->select([
                'e.id as employee_id',
                'e.employee_number',
                'e.full_name',
                'd.name as department_name',
            ])
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS pending', [PermitStatus::Pending->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS approved', [PermitStatus::Approved->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS rejected', [PermitStatus::Rejected->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS cancelled', [PermitStatus::Cancelled->value])
            ->selectRaw('COUNT(CASE WHEN '.$this->outSql().' THEN 1 END) AS out_count')
            ->selectRaw('COUNT(CASE WHEN '.$this->outstandingSql().' THEN 1 END) AS outstanding_count')
            ->selectRaw('COUNT(CASE WHEN '.$this->overdueSql().' THEN 1 END) AS overdue_count', [now()])
            ->orderBy($sortColumn, $filters['dir'])
            ->orderBy('e.full_name');

        return $query->paginate($filters['per_page'])->through(fn (object $row): array => [
            'employee_id' => $row->employee_id,
            'employee_number' => $row->employee_number,
            'full_name' => $row->full_name,
            'department_name' => $row->department_name,
            'total_permits' => (int) $row->total,
            'pending' => (int) $row->pending,
            'approved' => (int) $row->approved,
            'rejected' => (int) $row->rejected,
            'cancelled' => (int) $row->cancelled,
            'out_count' => (int) $row->out_count,
            'outstanding_count' => (int) $row->outstanding_count,
            'overdue_count' => (int) $row->overdue_count,
        ]);
    }

    /**
     * Report grouped by goods category.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function byCategory(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->join('goods_categories as c', 'c.id', '=', 'g.category_id')
            ->groupBy('c.id', 'c.name', 'c.default_color', 'c.custom_color', 'c.requires_vehicle')
            ->select([
                'c.id as category_id',
                'c.name',
                'c.default_color',
                'c.custom_color',
                'c.requires_vehicle',
            ])
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS pending', [PermitStatus::Pending->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS approved', [PermitStatus::Approved->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS rejected', [PermitStatus::Rejected->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS cancelled', [PermitStatus::Cancelled->value])
            ->selectRaw('COUNT(CASE WHEN g.ownership_status = ? THEN 1 END) AS ownership_none', [OwnershipStatus::None->value])
            ->selectRaw('COUNT(CASE WHEN g.ownership_status = ? THEN 1 END) AS ownership_borrowed', [OwnershipStatus::Borrowed->value])
            ->selectRaw('COUNT(CASE WHEN g.ownership_status = ? THEN 1 END) AS ownership_personal', [OwnershipStatus::Personal->value])
            ->selectRaw('COUNT(CASE WHEN g.ownership_status = ? THEN 1 END) AS ownership_cooperative', [OwnershipStatus::Cooperative->value])
            ->orderByDesc('total')
            ->orderBy('c.name')
            ->get();

        $grandTotal = (int) $rows->sum('total');

        return [
            'range' => $this->rangeMeta($filters),
            'total_permits' => $grandTotal,
            'items' => $rows->map(fn (object $row): array => [
                'category_id' => $row->category_id,
                'name' => $row->name,
                'color' => $row->custom_color ?? $row->default_color,
                'requires_vehicle' => (bool) $row->requires_vehicle,
                'total_permits' => (int) $row->total,
                'percentage' => $grandTotal > 0 ? round(((int) $row->total / $grandTotal) * 100, 1) : 0.0,
                'pending' => (int) $row->pending,
                'approved' => (int) $row->approved,
                'rejected' => (int) $row->rejected,
                'cancelled' => (int) $row->cancelled,
                'ownership' => [
                    OwnershipStatus::None->value => (int) $row->ownership_none,
                    OwnershipStatus::Borrowed->value => (int) $row->ownership_borrowed,
                    OwnershipStatus::Personal->value => (int) $row->ownership_personal,
                    OwnershipStatus::Cooperative->value => (int) $row->ownership_cooperative,
                ],
            ])->values()->all(),
        ];
    }

    /**
     * Report grouped by department.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function byDepartment(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->join('departments as d', 'd.id', '=', 'p.department_id')
            ->groupBy('d.id', 'd.name')
            ->select([
                'd.id as department_id',
                'd.name',
            ])
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS pending', [PermitStatus::Pending->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS approved', [PermitStatus::Approved->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS rejected', [PermitStatus::Rejected->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS cancelled', [PermitStatus::Cancelled->value])
            ->selectRaw('COUNT(CASE WHEN '.$this->outstandingSql().' THEN 1 END) AS outstanding_count')
            ->selectRaw('COUNT(CASE WHEN '.$this->overdueSql().' THEN 1 END) AS overdue_count', [now()])
            ->orderByDesc('total')
            ->orderBy('d.name')
            ->get();

        $grandTotal = (int) $rows->sum('total');

        return [
            'range' => $this->rangeMeta($filters),
            'total_permits' => $grandTotal,
            'items' => $rows->map(fn (object $row): array => [
                'department_id' => $row->department_id,
                'name' => $row->name,
                'total_permits' => (int) $row->total,
                'percentage' => $grandTotal > 0 ? round(((int) $row->total / $grandTotal) * 100, 1) : 0.0,
                'pending' => (int) $row->pending,
                'approved' => (int) $row->approved,
                'rejected' => (int) $row->rejected,
                'cancelled' => (int) $row->cancelled,
                'outstanding_count' => (int) $row->outstanding_count,
                'overdue_count' => (int) $row->overdue_count,
            ])->values()->all(),
        ];
    }

    /**
     * Report grouped by ownership status.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function byOwnership(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->groupBy('g.ownership_status')
            ->select('g.ownership_status')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS approved', [PermitStatus::Approved->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS rejected', [PermitStatus::Rejected->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS pending', [PermitStatus::Pending->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS cancelled', [PermitStatus::Cancelled->value])
            ->get()
            ->keyBy('ownership_status');

        $grandTotal = (int) $rows->sum('total');

        $items = collect(OwnershipStatus::cases())->map(function (OwnershipStatus $status) use ($rows, $grandTotal): array {
            $row = $rows->get($status->value);
            $total = (int) ($row->total ?? 0);

            return [
                'ownership_status' => $status->value,
                'total_permits' => $total,
                'percentage' => $grandTotal > 0 ? round(($total / $grandTotal) * 100, 1) : 0.0,
                'pending' => (int) ($row->pending ?? 0),
                'approved' => (int) ($row->approved ?? 0),
                'rejected' => (int) ($row->rejected ?? 0),
                'cancelled' => (int) ($row->cancelled ?? 0),
            ];
        })->all();

        return [
            'range' => $this->rangeMeta($filters),
            'total_permits' => $grandTotal,
            'items' => $items,
        ];
    }

    /**
     * Report grouped by vehicle plate & driver (for permits with vehicle info).
     *
     * @param  array<string, mixed>  $filters
     */
    public function byVehicle(array $filters): LengthAwarePaginator
    {
        $query = $this->baseQuery($filters)
            ->whereNotNull('g.vehicle_plate_no')
            ->groupBy('g.vehicle_plate_no', 'g.vehicle_driver')
            ->select([
                'g.vehicle_plate_no',
                'g.vehicle_driver',
            ])
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS approved', [PermitStatus::Approved->value])
            ->selectRaw('COUNT(CASE WHEN '.$this->outSql().' THEN 1 END) AS out_count')
            ->selectRaw('MAX(p.planned_out_at) AS last_out_at')
            ->orderByDesc('total')
            ->orderBy('g.vehicle_plate_no');

        return $query->paginate($filters['per_page'])->through(fn (object $row): array => [
            'vehicle_plate_no' => $row->vehicle_plate_no,
            'vehicle_driver' => $row->vehicle_driver,
            'total_permits' => (int) $row->total,
            'approved' => (int) $row->approved,
            'out_count' => (int) $row->out_count,
            'last_out_at' => $row->last_out_at ? Carbon::parse($row->last_out_at)->format('Y-m-d H:i') : null,
        ]);
    }

    /**
     * Time-series trend grouped by day, month, or year. Missing buckets are zero-filled.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function trend(array $filters): array
    {
        $groupBy = $filters['group_by'];
        $column = 'p.'.$filters['date_field'];
        $periodExpr = $this->periodSql($column, $groupBy);

        $rows = $this->baseQuery($filters)
            ->selectRaw("{$periodExpr} AS period")
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS pending', [PermitStatus::Pending->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS approved', [PermitStatus::Approved->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS rejected', [PermitStatus::Rejected->value])
            ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS cancelled', [PermitStatus::Cancelled->value])
            ->groupByRaw($periodExpr)
            ->orderBy('period')
            ->get()
            ->keyBy('period');

        $buckets = $this->generateBuckets($filters['from'], $filters['to'], $groupBy);

        return [
            'range' => $this->rangeMeta($filters),
            'group_by' => $groupBy,
            'items' => array_map(function (string $period) use ($rows): array {
                $row = $rows->get($period);

                return [
                    'period' => $period,
                    'total' => (int) ($row->total ?? 0),
                    'pending' => (int) ($row->pending ?? 0),
                    'approved' => (int) ($row->approved ?? 0),
                    'rejected' => (int) ($row->rejected ?? 0),
                    'cancelled' => (int) ($row->cancelled ?? 0),
                ];
            }, $buckets),
        ];
    }

    /**
     * Goods permits that are currently OUT, require return, and have not returned yet.
     *
     * @param  array<string, mixed>  $filters
     */
    public function outstanding(array $filters): LengthAwarePaginator
    {
        $now = now();

        $query = $this->baseQuery($filters)
            ->join('employees as e', 'e.id', '=', 'p.requester_id')
            ->leftJoin('departments as d', 'd.id', '=', 'p.department_id')
            ->leftJoin('goods_categories as c', 'c.id', '=', 'g.category_id')
            ->leftJoin('gate_logs as go', function ($join): void {
                $join->on('go.permit_id', '=', 'p.id')->where('go.direction', '=', GateService::OUT);
            })
            ->whereRaw($this->outstandingSql())
            ->when(
                $filters['overdue_only'],
                fn (Builder $builder) => $builder
                    ->whereNotNull('p.planned_return_at')
                    ->where('p.planned_return_at', '<', $now),
            )
            ->select([
                'p.id',
                'p.permit_no',
                'p.purpose',
                'p.planned_out_at',
                'p.planned_return_at',
                'e.full_name as requester_name',
                'e.employee_number as requester_number',
                'd.name as department_name',
                'c.name as category_name',
                'c.default_color as category_default_color',
                'c.custom_color as category_custom_color',
                'g.ownership_status',
                'g.vehicle_plate_no',
                'go.logged_at as gate_out_at',
            ])
            ->orderByRaw('p.planned_return_at IS NULL')
            ->orderBy('p.planned_return_at')
            ->orderBy('go.logged_at');

        $paginated = $query->paginate($filters['per_page']);
        $itemsByPermit = DB::table('goods_items')
            ->whereIn('permit_id', $paginated->getCollection()->pluck('id'))
            ->orderBy('sort_order')
            ->get(['permit_id', 'item_name', 'qty'])
            ->groupBy('permit_id');

        return $paginated->through(function (object $row) use ($now, $itemsByPermit): array {
            $plannedReturn = $row->planned_return_at ? Carbon::parse($row->planned_return_at) : null;
            $isOverdue = $plannedReturn !== null && $plannedReturn->lt($now);
            $items = $itemsByPermit->get($row->id, collect())
                ->map(fn (object $item): array => [
                    'item_name' => $item->item_name,
                    'qty' => $item->qty,
                ])
                ->values()
                ->all();

            return [
                'id' => $row->id,
                'permit_no' => $row->permit_no,
                'purpose' => $row->purpose,
                'requester_name' => $row->requester_name,
                'requester_number' => $row->requester_number,
                'department_name' => $row->department_name,
                'category' => $row->category_name ? [
                    'name' => $row->category_name,
                    'color' => $row->category_custom_color ?? $row->category_default_color,
                ] : null,
                'ownership_status' => $row->ownership_status,
                'vehicle_plate_no' => $row->vehicle_plate_no,
                'items' => $items,
                'planned_out_at' => $row->planned_out_at ? Carbon::parse($row->planned_out_at)->format('Y-m-d H:i') : null,
                'planned_return_at' => $plannedReturn?->format('Y-m-d H:i'),
                'gate_out_at' => $row->gate_out_at ? Carbon::parse($row->gate_out_at)->format('Y-m-d H:i') : null,
                'is_overdue' => $isOverdue,
                'overdue_hours' => $isOverdue ? round($plannedReturn->diffInMinutes($now) / 60, 1) : 0.0,
            ];
        });
    }

    /**
     * Approval SLA performance, auto-approvals, and admin overrides per stage.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function approvalPerformance(array $filters): array
    {
        $steps = DB::table('approval_steps as s')
            ->joinSub($this->baseQuery($filters)->select('p.id', 'p.created_at'), 'fp', 'fp.id', '=', 's.permit_id')
            ->select([
                's.permit_id',
                's.step_no',
                's.stage',
                's.status',
                's.decided_at',
                's.is_override',
                'fp.created_at as permit_created_at',
            ])
            ->orderBy('s.permit_id')
            ->orderBy('s.step_no')
            ->get();

        $byStage = [];

        foreach (ApprovalStage::cases() as $stage) {
            $byStage[$stage->value] = [
                'stage' => $stage->value,
                'total_steps' => 0,
                'approved' => 0,
                'rejected' => 0,
                'pending' => 0,
                'skipped' => 0,
                'cancelled' => 0,
                'override_count' => 0,
                'avg_decision_minutes' => null,
                '_durations' => [],
            ];
        }

        $prevDecidedByPermit = [];

        foreach ($steps as $step) {
            $bucket = &$byStage[$step->stage];
            $bucket['total_steps']++;

            match ($step->status) {
                ApprovalStatus::Approved->value => $bucket['approved']++,
                ApprovalStatus::Rejected->value => $bucket['rejected']++,
                ApprovalStatus::Pending->value => $bucket['pending']++,
                ApprovalStatus::Skipped->value => $bucket['skipped']++,
                ApprovalStatus::Cancelled->value => $bucket['cancelled']++,
                default => null,
            };

            if ($step->is_override) {
                $bucket['override_count']++;
            }

            if ($step->decided_at !== null && in_array($step->status, [ApprovalStatus::Approved->value, ApprovalStatus::Rejected->value], true)) {
                $start = $prevDecidedByPermit[$step->permit_id] ?? Carbon::parse($step->permit_created_at);
                $end = Carbon::parse($step->decided_at);
                $minutes = max(0, $start->diffInMinutes($end, false));
                $bucket['_durations'][] = $minutes;
                $prevDecidedByPermit[$step->permit_id] = $end;
            }
        }

        unset($bucket);

        $stages = array_values(array_map(function (array $stage): array {
            $durations = $stage['_durations'];
            $stage['avg_decision_minutes'] = $durations !== []
                ? round(array_sum($durations) / count($durations), 1)
                : null;
            unset($stage['_durations']);

            return $stage;
        }, $byStage));

        return [
            'range' => $this->rangeMeta($filters),
            'stages' => $stages,
        ];
    }

    /**
     * Paginated drill-down list of goods permits matching filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function permits(array $filters): LengthAwarePaginator
    {
        $ids = $this->baseQuery($filters)
            ->orderByDesc('p.'.$filters['date_field'])
            ->orderByDesc('p.id')
            ->paginate($filters['per_page'], ['p.id']);

        $permits = Permit::query()
            ->with([
                'requester',
                'department',
                'goodsPermit.category',
                'items' => fn ($query) => $query->orderBy('sort_order'),
            ])
            ->withCount('items')
            ->whereIn('id', $ids->getCollection()->pluck('id'))
            ->get()
            ->keyBy('id');

        $gateLogs = DB::table('gate_logs')
            ->whereIn('permit_id', $permits->keys())
            ->get(['permit_id', 'direction', 'logged_at'])
            ->groupBy('permit_id');

        return $ids->through(function (object $row) use ($permits, $gateLogs): array {
            /** @var Permit $permit */
            $permit = $permits->get($row->id);
            $goods = $permit->goodsPermit;
            $category = $goods?->category;
            $logs = $gateLogs->get($permit->id, collect());
            $out = $logs->firstWhere('direction', GateService::OUT);
            $in = $logs->firstWhere('direction', GateService::IN);

            return [
                'id' => $permit->id,
                'permit_no' => $permit->permit_no,
                'status' => $permit->status,
                'purpose' => $permit->purpose,
                'requester' => $permit->requester?->only(['id', 'employee_number', 'full_name']),
                'department' => $permit->department?->only(['id', 'name']),
                'category' => $category ? [
                    'id' => $category->id,
                    'name' => $category->name,
                    'color' => $category->custom_color ?? $category->default_color,
                ] : null,
                'ownership_status' => $goods?->ownership_status,
                'vehicle_plate_no' => $goods?->vehicle_plate_no,
                'vehicle_driver' => $goods?->vehicle_driver,
                'items_count' => (int) ($permit->items_count ?? 0),
                'items' => $permit->items
                    ->map(fn ($item): array => [
                        'item_name' => $item->item_name,
                        'qty' => $item->qty,
                    ])
                    ->values()
                    ->all(),
                'planned_out_at' => $permit->planned_out_at?->format('Y-m-d H:i'),
                'planned_return_at' => $permit->planned_return_at?->format('Y-m-d H:i'),
                'gate_out_at' => $out ? Carbon::parse($out->logged_at)->format('Y-m-d H:i') : null,
                'gate_in_at' => $in ? Carbon::parse($in->logged_at)->format('Y-m-d H:i') : null,
                'created_at' => $permit->created_at?->toIso8601String(),
            ];
        });
    }

    /**
     * Stream CSV export for filtered goods permits.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportPermits(array $filters): StreamedResponse
    {
        $filename = 'laporan-izin-barang-'.$filters['from']->format('Ymd').'-'.$filters['to']->format('Ymd').'.csv';

        return $this->streamCsv($filename, [
            'No. Izin',
            'Status',
            'NIK',
            'Pemohon',
            'Departemen',
            'Kategori',
            'Kepemilikan',
            'No. Pol',
            'Driver',
            'Keperluan',
            'Daftar Barang',
            'Rencana Keluar',
            'Rencana Kembali',
            'Keluar Aktual',
            'Kembali Aktual',
            'Tanggal Pengajuan',
        ], function ($out) use ($filters): void {
            $this->baseQuery($filters)
                ->join('employees as e', 'e.id', '=', 'p.requester_id')
                ->leftJoin('departments as d', 'd.id', '=', 'p.department_id')
                ->leftJoin('goods_categories as c', 'c.id', '=', 'g.category_id')
                ->leftJoin('gate_logs as go', fn ($join) => $join->on('go.permit_id', '=', 'p.id')->where('go.direction', '=', GateService::OUT))
                ->leftJoin('gate_logs as gi', fn ($join) => $join->on('gi.permit_id', '=', 'p.id')->where('gi.direction', '=', GateService::IN))
                ->select([
                    'p.id',
                    'p.permit_no',
                    'p.status',
                    'e.employee_number',
                    'e.full_name as requester_name',
                    'd.name as department_name',
                    'c.name as category_name',
                    'g.ownership_status',
                    'g.vehicle_plate_no',
                    'g.vehicle_driver',
                    'p.purpose',
                    'p.planned_out_at',
                    'p.planned_return_at',
                    'go.logged_at as gate_out_at',
                    'gi.logged_at as gate_in_at',
                    'p.created_at',
                ])
                ->orderByDesc('p.'.$filters['date_field'])
                ->orderByDesc('p.id')
                ->chunk(200, function ($rows) use ($out): void {
                    $itemsByPermit = DB::table('goods_items')
                        ->whereIn('permit_id', $rows->pluck('id'))
                        ->orderBy('sort_order')
                        ->get(['permit_id', 'item_name', 'qty'])
                        ->groupBy('permit_id');

                    foreach ($rows as $row) {
                        $items = $itemsByPermit->get($row->id, collect())
                            ->map(fn (object $item): string => $item->item_name.' ('.$item->qty.')')
                            ->implode('; ');

                        fputcsv($out, [
                            $row->permit_no,
                            $row->status,
                            $row->employee_number,
                            $row->requester_name,
                            $row->department_name,
                            $row->category_name,
                            $row->ownership_status,
                            $row->vehicle_plate_no,
                            $row->vehicle_driver,
                            $row->purpose,
                            $items,
                            $this->formatCsvDate($row->planned_out_at),
                            $this->formatCsvDate($row->planned_return_at),
                            $this->formatCsvDate($row->gate_out_at),
                            $this->formatCsvDate($row->gate_in_at),
                            $this->formatCsvDate($row->created_at),
                        ]);
                    }
                });
        });
    }

    /**
     * Stream CSV export for employee summary report.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportByEmployee(array $filters): StreamedResponse
    {
        $filename = 'laporan-per-karyawan-'.$filters['from']->format('Ymd').'-'.$filters['to']->format('Ymd').'.csv';

        return $this->streamCsv($filename, [
            'NIK',
            'Nama Karyawan',
            'Departemen',
            'Total Izin',
            'Disetujui',
            'Ditolak',
            'Menunggu',
            'Dibatalkan',
            'Sudah Keluar',
            'Belum Kembali',
            'Terlambat',
        ], function ($out) use ($filters): void {
            $rows = $this->baseQuery($filters)
                ->join('employees as e', 'e.id', '=', 'p.requester_id')
                ->leftJoin('departments as d', 'd.id', '=', 'p.department_id')
                ->groupBy('e.id', 'e.employee_number', 'e.full_name', 'd.name')
                ->select([
                    'e.employee_number',
                    'e.full_name',
                    'd.name as department_name',
                ])
                ->selectRaw('COUNT(*) AS total')
                ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS approved', [PermitStatus::Approved->value])
                ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS rejected', [PermitStatus::Rejected->value])
                ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS pending', [PermitStatus::Pending->value])
                ->selectRaw('COUNT(CASE WHEN p.status = ? THEN 1 END) AS cancelled', [PermitStatus::Cancelled->value])
                ->selectRaw('COUNT(CASE WHEN '.$this->outSql().' THEN 1 END) AS out_count')
                ->selectRaw('COUNT(CASE WHEN '.$this->outstandingSql().' THEN 1 END) AS outstanding_count')
                ->selectRaw('COUNT(CASE WHEN '.$this->overdueSql().' THEN 1 END) AS overdue_count', [now()])
                ->orderByDesc('total')
                ->orderBy('e.full_name')
                ->get();

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->employee_number,
                    $row->full_name,
                    $row->department_name,
                    (int) $row->total,
                    (int) $row->approved,
                    (int) $row->rejected,
                    (int) $row->pending,
                    (int) $row->cancelled,
                    (int) $row->out_count,
                    (int) $row->outstanding_count,
                    (int) $row->overdue_count,
                ]);
            }
        });
    }

    /**
     * Stream CSV export for outstanding/overdue goods permits.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportOutstanding(array $filters): StreamedResponse
    {
        $now = now();
        $filename = 'laporan-belum-kembali-'.$filters['from']->format('Ymd').'-'.$filters['to']->format('Ymd').'.csv';

        return $this->streamCsv($filename, [
            'No. Izin',
            'NIK',
            'Pemohon',
            'Departemen',
            'Kategori',
            'Kepemilikan',
            'No. Pol',
            'Keperluan',
            'Keluar Aktual',
            'Rencana Kembali',
            'Status',
            'Terlambat (Jam)',
        ], function ($out) use ($filters, $now): void {
            $this->baseQuery($filters)
                ->join('employees as e', 'e.id', '=', 'p.requester_id')
                ->leftJoin('departments as d', 'd.id', '=', 'p.department_id')
                ->leftJoin('goods_categories as c', 'c.id', '=', 'g.category_id')
                ->leftJoin('gate_logs as go', fn ($join) => $join->on('go.permit_id', '=', 'p.id')->where('go.direction', '=', GateService::OUT))
                ->whereRaw($this->outstandingSql())
                ->when(
                    $filters['overdue_only'],
                    fn (Builder $builder) => $builder
                        ->whereNotNull('p.planned_return_at')
                        ->where('p.planned_return_at', '<', $now),
                )
                ->select([
                    'p.id',
                    'p.permit_no',
                    'e.employee_number',
                    'e.full_name as requester_name',
                    'd.name as department_name',
                    'c.name as category_name',
                    'g.ownership_status',
                    'g.vehicle_plate_no',
                    'p.purpose',
                    'go.logged_at as gate_out_at',
                    'p.planned_return_at',
                ])
                ->orderByRaw('p.planned_return_at IS NULL')
                ->orderBy('p.planned_return_at')
                ->orderBy('go.logged_at')
                ->chunk(200, function ($rows) use ($out, $now): void {
                    foreach ($rows as $row) {
                        $plannedReturn = $row->planned_return_at ? Carbon::parse($row->planned_return_at) : null;
                        $isOverdue = $plannedReturn !== null && $plannedReturn->lt($now);
                        $overdueHours = $isOverdue ? round($plannedReturn->diffInMinutes($now) / 60, 1) : 0;

                        fputcsv($out, [
                            $row->permit_no,
                            $row->employee_number,
                            $row->requester_name,
                            $row->department_name,
                            $row->category_name,
                            $row->ownership_status,
                            $row->vehicle_plate_no,
                            $row->purpose,
                            $this->formatCsvDate($row->gate_out_at),
                            $plannedReturn?->format('Y-m-d H:i') ?? 'Tidak ditentukan',
                            $isOverdue ? 'Terlambat' : 'Di luar',
                            $overdueHours,
                        ]);
                    }
                });
        });
    }

    /**
     * @param  list<string>  $headers
     * @param  callable(resource): void  $writer
     */
    private function streamCsv(string $filename, array $headers, callable $writer): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $writer): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            // UTF-8 BOM for proper Excel compatibility.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            $writer($out);
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    private function formatCsvDate(?string $value): string
    {
        return $value ? Carbon::parse($value)->format('Y-m-d H:i') : '';
    }

    /**
     * Base query scoped to non-deleted goods permits and common filters.
     *
     * @param  array<string, mixed>  $filters
     */
    private function baseQuery(array $filters): Builder
    {
        $dateColumn = 'p.'.$filters['date_field'];

        return DB::table('permits as p')
            ->join('goods_permits as g', 'g.permit_id', '=', 'p.id')
            ->whereNull('p.deleted_at')
            ->where('p.permit_type', PermitType::Goods->value)
            ->whereBetween($dateColumn, [$filters['from'], $filters['to']])
            ->when($filters['status'], fn (Builder $q, string $status) => $q->where('p.status', $status))
            ->when($filters['department_id'], fn (Builder $q, string $id) => $q->where('p.department_id', $id))
            ->when($filters['category_id'], fn (Builder $q, string $id) => $q->where('g.category_id', $id))
            ->when($filters['ownership_status'], fn (Builder $q, string $status) => $q->where('g.ownership_status', $status))
            ->when($filters['requester_id'], fn (Builder $q, string $id) => $q->where('p.requester_id', $id))
            ->when($filters['q'], function (Builder $q, string $term): void {
                $like = '%'.addcslashes($term, '%_\\').'%';

                $q->where(fn (Builder $match) => $match
                    ->where('p.permit_no', 'like', $like)
                    ->orWhereExists(fn (Builder $emp) => $emp
                        ->select(DB::raw(1))
                        ->from('employees as rq')
                        ->whereColumn('rq.id', 'p.requester_id')
                        ->where(fn (Builder $name) => $name
                            ->where('rq.full_name', 'like', $like)
                            ->orWhere('rq.employee_number', 'like', $like))));
            });
    }

    private function outSql(): string
    {
        return "EXISTS (SELECT 1 FROM gate_logs gl_out WHERE gl_out.permit_id = p.id AND gl_out.direction = 'OUT')";
    }

    private function inSql(): string
    {
        return "EXISTS (SELECT 1 FROM gate_logs gl_in WHERE gl_in.permit_id = p.id AND gl_in.direction = 'IN')";
    }

    private function outstandingSql(): string
    {
        return "p.status = 'APPROVED'"
            .' AND '.$this->outSql()
            .' AND NOT '.$this->inSql()
            ." AND (p.planned_return_at IS NOT NULL OR g.ownership_status = 'BORROWED')";
    }

    private function overdueSql(): string
    {
        return $this->outstandingSql().' AND p.planned_return_at IS NOT NULL AND p.planned_return_at < ?';
    }

    private function periodSql(string $column, string $groupBy): string
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            return match ($groupBy) {
                'day' => "strftime('%Y-%m-%d', {$column})",
                'year' => "strftime('%Y', {$column})",
                default => "strftime('%Y-%m', {$column})",
            };
        }

        return match ($groupBy) {
            'day' => "DATE_FORMAT({$column}, '%Y-%m-%d')",
            'year' => "DATE_FORMAT({$column}, '%Y')",
            default => "DATE_FORMAT({$column}, '%Y-%m')",
        };
    }

    /** @return list<string> */
    private function generateBuckets(Carbon $from, Carbon $to, string $groupBy): array
    {
        $buckets = [];
        $cursor = $from->copy();

        if ($groupBy === 'day') {
            $cursor->startOfDay();
            $limit = 366;
            while ($cursor->lte($to) && count($buckets) < $limit) {
                $buckets[] = $cursor->format('Y-m-d');
                $cursor->addDay();
            }

            return $buckets;
        }

        if ($groupBy === 'year') {
            $cursor->startOfYear();
            $limit = 30;
            while ($cursor->lte($to) && count($buckets) < $limit) {
                $buckets[] = $cursor->format('Y');
                $cursor->addYear();
            }

            return $buckets;
        }

        $cursor->startOfMonth();
        $limit = 60;
        while ($cursor->lte($to) && count($buckets) < $limit) {
            $buckets[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        return $buckets;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{from: string, to: string, date_field: string}
     */
    private function rangeMeta(array $filters): array
    {
        return [
            'from' => $filters['from']->toDateString(),
            'to' => $filters['to']->toDateString(),
            'date_field' => $filters['date_field'],
        ];
    }
}
