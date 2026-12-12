<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum BackupOperation: string
{
    use HasValues;

    case BACKUP = "BACKUP";
    case RESTORE = "RESTORE";
}
