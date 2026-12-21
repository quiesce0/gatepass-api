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
            $createdIds[$item['employee_number']] = Employee::create([
                'employee_number' => $item['employee_number'],
                'full_name' => $item['full_name'],
                'department_id' => $item['department_id'],
                'level' => $item['level'],
                'self_approve' => false,
                'is_active' => true,
            ])->id;
        }

        $links = [];

        foreach ($rows as $item) {
            foreach (array_unique($item['approver_employee_numbers'] ?? []) as $approverEmployeeNumber) {
                $links[] = [
                    'employee_id' => $createdIds[$item['employee_number']],
                    'approver_id' => $createdIds[$approverEmployeeNumber] ?? $existingApprovers[$approverEmployeeNumber]->id,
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

        $firstRowByEmployeeNumber = [];
        $fileLevelByEmployeeNumber = [];

        foreach ($rows as $item) {
            $employeeNumber = $item['employee_number'];

            if (isset($firstRowByEmployeeNumber[$employeeNumber])) {
                $found[] = [$item['row'], "NIK {$employeeNumber} sama dengan baris {$firstRowByEmployeeNumber[$employeeNumber]}."];

                continue;
            }

            $firstRowByEmployeeNumber[$employeeNumber] = $item['row'];
            $fileLevelByEmployeeNumber[$employeeNumber] = EmployeeLevel::from($item['level']);
        }

        $registered = Employee::query()
            ->whereIn('employee_number', array_keys($firstRowByEmployeeNumber))
            ->pluck('employee_number')
            ->flip();

        foreach ($rows as $item) {
            if ($registered->has($item['employee_number'])) {
                $found[] = [$item['row'], "NIK {$item['employee_number']} sudah terdaftar."];
            }
        }

        $externalEmployeeNumbers = collect($rows)
            ->flatMap(fn(array $item): array => $item['approver_employee_numbers'] ?? [])
            ->unique()
            ->reject(fn(string $employeeNumber): bool => isset($firstRowByEmployeeNumber[$employeeNumber]))
            ->values()
            ->all();

        $existingApprovers = Employee::query()
            ->whereIn('employee_number', $externalEmployeeNumbers)
            ->lockForUpdate()
            ->get()
            ->keyBy('employee_number')
            ->all();

        foreach ($rows as $item) {
            array_push($found, ...$this->approverIssues($item, $fileLevelByEmployeeNumber, $existingApprovers));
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
     * @param  array<string, EmployeeLevel>  $fileLevelByEmployeeNumber
     * @param  array<string, Employee>  $existingApprovers
     * @return list<array{0: int, 1: string}>
     */
    private function approverIssues(array $item, array $fileLevelByEmployeeNumber, array $existingApprovers): array
    {
        $approverEmployeeNumbers = array_values(array_unique($item['approver_employee_numbers'] ?? []));

        if ($approverEmployeeNumbers === []) {
            return [];
        }

        $row = $item['row'];
        $level = EmployeeLevel::from($item['level']);

        if ($level === EmployeeLevel::MANAGER) {
            return [[$row, 'Manager tidak memiliki atasan.']];
        }

        $issues = [];

        foreach ($approverEmployeeNumbers as $approverEmployeeNumber) {
            if ($approverEmployeeNumber === $item['employee_number']) {
                $issues[] = [$row, 'Atasan tidak boleh diri sendiri.'];

                continue;
            }

            if (isset($fileLevelByEmployeeNumber[$approverEmployeeNumber])) {
                $approverLevel = $fileLevelByEmployeeNumber[$approverEmployeeNumber];
            } elseif (isset($existingApprovers[$approverEmployeeNumber])) {
                if (! $existingApprovers[$approverEmployeeNumber]->is_active) {
                    $issues[] = [$row, "Atasan dengan NIK {$approverEmployeeNumber} tidak aktif."];

                    continue;
                }

                $approverLevel = $existingApprovers[$approverEmployeeNumber]->level;
            } else {
                $issues[] = [$row, "Atasan dengan NIK {$approverEmployeeNumber} tidak ditemukan."];

                continue;
            }

            if ($approverLevel->rank() <= $level->rank()) {
                $issues[] = [$row, "Atasan dengan NIK {$approverEmployeeNumber} berlevel tidak lebih tinggi."];
            }
        }

        return $issues;
    }
}
