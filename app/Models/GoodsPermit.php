<?php

namespace App\Models;

use App\Enums\OwnershipStatus;
use App\Enums\PermitType;
use Database\Factories\GoodsPermitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'permit_id',
    'permit_type',
    'category_id',
    'ownership_status',
    'borrow_note',
    'vehicle_plate_no',
    'vehicle_driver',
])]
class GoodsPermit extends Model
{
    /** @use HasFactory<GoodsPermitFactory> */
    use HasFactory;

    protected $primaryKey = 'permit_id';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'permit_type' => PermitType::class,
            'ownership_status' => OwnershipStatus::class,
        ];
    }

    /** @return BelongsTo<Permit, GoodsPermit> */
    public function permit(): BelongsTo
    {
        return $this->belongsTo(Permit::class);
    }

    /** @return BelongsTo<GoodsCategory, GoodsPermit> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(GoodsCategory::class, 'category_id')
            ->withTrashed();
    }
}
