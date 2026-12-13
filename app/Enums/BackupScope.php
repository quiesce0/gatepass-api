<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum BackupScope: string
{
    use HasValues;

    case DATABASE = "DATABASE";
    case ATTACHMENTS = "ATTACHMENTS";
    case FULL = "FULL";
}
