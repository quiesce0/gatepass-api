<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum OwnershipStatus: string
{
    use HasValues;

    case None = "NONE";
    case Borrowed = "BORROWED";
    case Personal = "PERSONAL";
    case Cooperative = "COOPERATIVE";
}
