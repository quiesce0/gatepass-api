<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumHelpers;

enum BackupScope: string
{
    use HasEnumHelpers;

    case DATABASE = "DATABASE";
    case ATTACHMENTS = "ATTACHMENTS";
    case FULL = "FULL";
}
