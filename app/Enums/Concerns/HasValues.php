<?php

namespace App\Enums\Concerns;

trait HasValues
{
    /** @return list<static> */
    abstract public static function cases(): array;

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), "value");
    }
}
