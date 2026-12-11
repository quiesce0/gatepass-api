<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumHelpers;

enum RoleCode: string
{
    use HasEnumHelpers;

    case ADMIN = "admin";
    case SECURITY = "security";
    case HR = "hr";
    case SUPERVISOR = "supervisor";
    case EMPLOYEE = "employee";

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => "Administrator",
            self::SECURITY => "Security",
            self::HR => "Personalia",
            self::SUPERVISOR => "Supervisor",
            self::EMPLOYEE => "Karyawan",
        };
    }
}
