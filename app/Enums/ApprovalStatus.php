<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum ApprovalStatus: string
{
    use HasValues;

    case Waiting = "WAITING";
    case Pending = "PENDING";
    case Approved = "APPROVED";
    case Rejected = "REJECTED";
    case Skipped = "SKIPPED";
    case Cancelled = "CANCELLED";
}
