<?php

namespace App\Models;

use Database\Factories\GoodsItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'permit_id',
    'item_name',
    'qty',
    'sort_order',
])]
class GoodsItem extends Model
{
    /** @use HasFactory<GoodsItemFactory> */
    use HasFactory;

    use HasUuids;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<Permit, GoodsItem> */
    public function permit(): BelongsTo
    {
        return $this->belongsTo(Permit::class);
    }
}
