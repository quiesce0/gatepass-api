<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum PermitStatus: string
{
    use HasValues;

    case Pending = "PENDING";
    case Approved = "APPROVED";
    case Rejected = "REJECTED";
    case Cancelled = "CANCELLED";
}
