<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumHelpers;

enum AppSettingValueType: string
{
    use HasEnumHelpers;

    case STRING = "STRING";
    case INTEGER = "INTEGER";
    case BOOLEAN = "BOOLEAN";
    case JSON = "JSON";
}
