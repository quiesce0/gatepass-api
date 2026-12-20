<?php

namespace App\Services;

use App\Enums\EmployeeLevel;
use App\Exceptions\EmployeeImportException;
use App\Models\Employee;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class EmployeeImportService
{
    public const MAX_ROWS = 500;

    private const MAX_REPORTED_ISSUES = 100;

    /**
     * All rows are imported or none at all.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return int Number of employees created.
     *
     * @throws EmployeeImportException
     */
    public function import(array $rows): int
    {
        try {
            return DB::transaction(fn(): int => $this->run($rows));
        } catch (UniqueConstraintViolationException) {
            throw new EmployeeImportException(['NIK sudah didaftarkan oleh proses lain. Muat ulang halaman lalu coba lagi.']);
        }
    }

    /** @param list<array<string, mixed>> $rows */
    private function run(array $rows): int
    {
        $existingApprovers = [];
        $issues = $this->findIssues($rows, $existingApprovers);

        if ($issues !== []) {
            throw new EmployeeImportException($issues);
        }

        $createdIds = [];

        foreach ($rows as $item) {
            $createdIds[$item['national_id']] = Employee::create([
                'national_id' => $item['national_id'],
                'full_name' => $item['full_name'],
                'department_id' => $item['department_id'],
                'level' => $item['level'],
                'self_approve' => false,
                'is_active' => true,
            ])->id;
        }

        $links = [];

        foreach ($rows as $item) {
            foreach (array_unique($item['approver_national_ids'] ?? []) as $approverNationalId) {
                $links[] = [
                    'employee_id' => $createdIds[$item['national_id']],
                    'approver_id' => $createdIds[$approverNationalId] ?? $existingApprovers[$approverNationalId]->id,
                ];
            }
        }

        foreach (array_chunk($links, 500) as $chunk) {
            DB::table('employee_approvers')->insert($chunk);
        }

        return count($rows);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, Employee>  $existingApprovers  Populated with approvers already in the database, keyed by national ID.
     * @return list<string>
     */
    private function findIssues(array $rows, array &$existingApprovers): array
    {
        /** @var list<array{0: int, 1: string}> $found */
        $found = [];

        $firstRowByNationalId = [];
        $fileLevelByNationalId = [];

        foreach ($rows as $item) {
            $nationalId = $item['national_id'];

            if (isset($firstRowByNationalId[$nationalId])) {
                $found[] = [$item['row'], "NIK {$nationalId} sama dengan baris {$firstRowByNationalId[$nationalId]}."];

                continue;
            }

            $firstRowByNationalId[$nationalId] = $item['row'];
            $fileLevelByNationalId[$nationalId] = EmployeeLevel::from($item['level']);
        }

        $registered = Employee::query()
            ->whereIn('national_id', array_keys($firstRowByNationalId))
            ->pluck('national_id')
            ->flip();

        foreach ($rows as $item) {
            if ($registered->has($item['national_id'])) {
                $found[] = [$item['row'], "NIK {$item['national_id']} sudah terdaftar."];
            }
        }

        $externalNationalIds = collect($rows)
            ->flatMap(fn(array $item): array => $item['approver_national_ids'] ?? [])
            ->unique()
            ->reject(fn(string $nationalId): bool => isset($firstRowByNationalId[$nationalId]))
            ->values()
            ->all();

        $existingApprovers = Employee::query()
            ->whereIn('national_id', $externalNationalIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('national_id')
            ->all();

        foreach ($rows as $item) {
            array_push($found, ...$this->approverIssues($item, $fileLevelByNationalId, $existingApprovers));
        }

        usort($found, fn(array $a, array $b): int => $a[0] <=> $b[0]);

        return array_slice(
            array_map(fn(array $issue): string => "Baris {$issue[0]}: {$issue[1]}", $found),
            0,
            self::MAX_REPORTED_ISSUES,
        );
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, EmployeeLevel>  $fileLevelByNationalId
     * @param  array<string, Employee>  $existingApprovers
     * @return list<array{0: int, 1: string}>
     */
    private function approverIssues(array $item, array $fileLevelByNationalId, array $existingApprovers): array
    {
        $approverNationalIds = array_values(array_unique($item['approver_national_ids'] ?? []));

        if ($approverNationalIds === []) {
            return [];
        }

        $row = $item['row'];
        $level = EmployeeLevel::from($item['level']);

        if ($level === EmployeeLevel::MANAGER) {
            return [[$row, 'Manager tidak memiliki atasan.']];
        }

        $issues = [];

        foreach ($approverNationalIds as $approverNationalId) {
            if ($approverNationalId === $item['national_id']) {
                $issues[] = [$row, 'Atasan tidak boleh diri sendiri.'];

                continue;
            }

            if (isset($fileLevelByNationalId[$approverNationalId])) {
                $approverLevel = $fileLevelByNationalId[$approverNationalId];
            } elseif (isset($existingApprovers[$approverNationalId])) {
                if (! $existingApprovers[$approverNationalId]->is_active) {
                    $issues[] = [$row, "Atasan dengan NIK {$approverNationalId} tidak aktif."];

                    continue;
                }

                $approverLevel = $existingApprovers[$approverNationalId]->level;
            } else {
                $issues[] = [$row, "Atasan dengan NIK {$approverNationalId} tidak ditemukan."];

                continue;
            }

            if ($approverLevel->rank() <= $level->rank()) {
                $issues[] = [$row, "Atasan dengan NIK {$approverNationalId} berlevel tidak lebih tinggi."];
            }
        }

        return $issues;
    }
}
