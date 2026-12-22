<?php

namespace App\Services;

use App\Enums\PermitType;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use LogicException;

class PermitNumberGenerator
{
    /**
     * Must be called inside the permit creation transaction: if the transaction is rolled back,
     * the counter rolls back with it so no numbers are skipped.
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
