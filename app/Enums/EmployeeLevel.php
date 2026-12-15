<?php

namespace App\Enums;

enum EmployeeLevel: string
{
    case STAFF = 'STAFF';
    case SUPERVISOR = 'SUPERVISOR';
    case MANAGER = 'MANAGER';

    public function label(): string
    {
        return match ($this) {
            self::STAFF => 'Staff',
            self::SUPERVISOR => 'Supervisor',
            self::MANAGER => 'Manager',
        };
    }

    public function canApprove(): bool
    {
        return $this !== self::STAFF;
    }
}
