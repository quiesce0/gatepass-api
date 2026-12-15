<?php

namespace App\Http\Resources;

use App\Models\GoodsCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GoodsCategory */
class GoodsCategoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'default_color' => $this->default_color,
            'custom_color' => $this->custom_color,
            'color' => $this->custom_color ?? $this->default_color,
            'requires_vehicle' => $this->requires_vehicle,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'permits_count' => $this->when(
                array_key_exists('permits_count', $this->resource->getAttributes()),
                fn() => (int) $this->permits_count,
            ),
        ];
    }
}
