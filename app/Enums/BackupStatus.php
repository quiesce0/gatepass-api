<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumHelpers;

enum BackupStatus: string
{
    use HasEnumHelpers;

    case RUNNING = "RUNNING";
    case SUCCESS = "SUCCESS";
    case FAILED = "FAILED";
}
