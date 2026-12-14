<?php

namespace App\Models;

use Database\Factories\ApprovalTokenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'token_hash',
    'step_id',
    'user_id',
    'expires_at',
    'used_at',
])]
class ApprovalToken extends Model
{
    /** @use HasFactory<ApprovalTokenFactory> */
    use HasFactory;

    protected $primaryKey = 'token_hash';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ApprovalStep, ApprovalToken> */
    public function step(): BelongsTo
    {
        return $this->belongsTo(ApprovalStep::class, 'step_id');
    }

    /** @return BelongsTo<User, ApprovalToken> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
