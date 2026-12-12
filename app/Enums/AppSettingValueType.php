<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum AppSettingValueType: string
{
    use HasValues;

    case STRING = "STRING";
    case INTEGER = "INTEGER";
    case BOOLEAN = "BOOLEAN";
    case JSON = "JSON";
}
