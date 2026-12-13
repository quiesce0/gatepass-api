<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum ApprovalStage: string
{
    use HasValues;

    case Department = "DEPARTMENT";
    case Hr = "HR";
}
