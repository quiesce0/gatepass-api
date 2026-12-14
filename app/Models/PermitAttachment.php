<?php

namespace App\Models;

use Database\Factories\PermitAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'permit_id',
    'path',
    'original_name',
    'mime',
    'size_bytes',
])]
class PermitAttachment extends Model
{
    /** @use HasFactory<PermitAttachmentFactory> */
    use HasFactory;

    use HasUuids;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    /** @return BelongsTo<Permit, PermitAttachment> */
    public function permit(): BelongsTo
    {
        return $this->belongsTo(Permit::class);
    }
}
