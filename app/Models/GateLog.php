<?php

namespace App\Models;

use App\Enums\GateDirection;
use Database\Factories\GateLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'permit_id',
    'direction',
    'officer_id',
    'logged_at',
    'note',
])]
class GateLog extends Model
{
    /** @use HasFactory<GateLogFactory> */
    use HasFactory;

    use HasUuids;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'direction' => GateDirection::class,
            'logged_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Permit, GateLog> */
    public function permit(): BelongsTo
    {
        return $this->belongsTo(Permit::class);
    }

    /** @return BelongsTo<User, GateLog> */
    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'officer_id');
    }
}
