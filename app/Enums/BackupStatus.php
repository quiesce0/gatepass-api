<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum BackupStatus: string
{
    use HasValues;

    case RUNNING = "RUNNING";
    case SUCCESS = "SUCCESS";
    case FAILED = "FAILED";
}
