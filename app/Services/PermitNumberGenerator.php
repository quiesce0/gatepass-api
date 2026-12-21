<?php

namespace App\Services;

use App\Enums\PermitType;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use LogicException;

class PermitNumberGenerator
{
    /**
     * Wajib dipanggil di dalam transaksi pembuatan izin: bila transaksi dibatalkan,
     * penghitung ikut kembali sehingga tidak ada nomor yang terlewat.
     */
    public function next(PermitType $type, CarbonInterface $at): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Penomoran izin harus berada di dalam transaksi.');
        }

        $period = $at->format('Ym');

        DB::table('permit_counters')->insertOrIgnore([
            'permit_type' => $type->value,
            'period' => $period,
            'last_no' => 0,
        ]);

        $counter = DB::table('permit_counters')
            ->where('permit_type', $type->value)
            ->where('period', $period)
            ->lockForUpdate()
            ->first();

        $next = $counter->last_no + 1;

        DB::table('permit_counters')
            ->where('permit_type', $type->value)
            ->where('period', $period)
            ->update(['last_no' => $next]);

        return sprintf('%s/%s/%s/%04d', $this->prefix($type), $at->format('Y'), $at->format('m'), $next);
    }

    private function prefix(PermitType $type): string
    {
        return match ($type) {
            PermitType::Goods => 'IB',
            PermitType::Employee => 'IK',
        };
    }
}
