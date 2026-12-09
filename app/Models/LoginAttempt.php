<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    "user_id",
    "email",
    "ip_address",
    "user_agent",
    "is_success",
    "failure_reason",
    "attempted_at",
])]
class LoginAttempt extends Model
{
    use HasUuids;

    protected $table = "login_attempts";

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            "is_success" => "boolean",
            "attempted_at" => "datetime",
        ];
    }
}
