<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum PermitType: string
{
    use HasValues;

    case Employee = "EMPLOYEE";
    case Goods = "GOODS";
}
