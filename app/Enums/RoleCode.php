<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum RoleCode: string
{
    use HasValues;

    case ADMIN = "admin";
    case SECURITY = "security";
    case HR = "hr";
    case EMPLOYEE = "employee";

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => "Administrator",
            self::SECURITY => "Security",
            self::HR => "Personalia",
            self::EMPLOYEE => "Karyawan",
        };
    }
}
