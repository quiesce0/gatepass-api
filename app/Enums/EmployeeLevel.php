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

    public function rank(): int
    {
        return match ($this) {
            self::STAFF => 0,
            self::SUPERVISOR => 1,
            self::MANAGER => 2,
        };
    }
}
