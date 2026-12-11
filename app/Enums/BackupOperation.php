<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumHelpers;

enum BackupOperation: string
{
    use HasEnumHelpers;

    case BACKUP = "BACKUP";
    case RESTORE = "RESTORE";
}
