<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum ExitCategory: string
{
    use HasValues;

    case Duty = "DUTY";
    case Personal = "PERSONAL";
}
