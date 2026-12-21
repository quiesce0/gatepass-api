<?php

namespace App\Models;

use Database\Factories\GoodsCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name',
    'description',
    'default_color',
    'custom_color',
    'requires_vehicle',
    'sort_order',
    'is_active',
])]
class GoodsCategory extends Model
{
    /** @use HasFactory<GoodsCategoryFactory> */
    use HasFactory;

    use HasUuids;
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'requires_vehicle' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<GoodsPermit, GoodsCategory> */
    public function goodsPermits(): HasMany
    {
        return $this->hasMany(GoodsPermit::class, 'category_id');
    }
}
