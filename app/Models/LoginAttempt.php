<?php

namespace App\Models;

use Database\Factories\LoginAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'identifier',
    'ip_address',
    'user_agent',
    'is_success',
    'failure_reason',
    'attempted_at',
])]
class LoginAttempt extends Model
{
    /** @use HasFactory<LoginAttemptFactory> */
    use HasFactory;

    use HasUuids;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'is_success' => 'boolean',
            'attempted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, LoginAttempt> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
