<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum GateDirection: string
{
    use HasValues;

    case Out = "OUT";
    case In = "IN";
}
