<?php

namespace App\Enums\Concerns;

/**
 * @method static list<\BackedEnum> cases()
 */
trait HasEnumHelpers
{
    /**
     * Return all backed values of the enum.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), "value");
    }
}
