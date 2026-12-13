<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum ExitType: string
{
    use HasValues;

    case Temporary = "TEMPORARY";
    case GoHome = "GO_HOME";
}
