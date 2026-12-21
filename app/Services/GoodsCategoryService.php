<?php

namespace App\Services;

use App\Models\GoodsCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GoodsCategoryService
{
    /** @param array<string, mixed> $data */
    public function create(array $data): GoodsCategory
    {
        return DB::transaction(fn (): GoodsCategory => GoodsCategory::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'default_color' => strtoupper($data['color']),
            'custom_color' => null,
            'requires_vehicle' => $data['requires_vehicle'] ?? false,
            'sort_order' => (int) GoodsCategory::query()->max('sort_order') + 1,
            'is_active' => true,
        ]));
    }

    /** @param array<string, mixed> $data */
    public function update(GoodsCategory $category, array $data): GoodsCategory
    {
        return DB::transaction(function () use ($category, $data): GoodsCategory {
            $locked = GoodsCategory::query()->lockForUpdate()->findOrFail($category->id);

            if (
                array_key_exists('requires_vehicle', $data)
                && (bool) $data['requires_vehicle'] !== $locked->requires_vehicle
                && $this->isUsed($locked)
            ) {
                $this->fail('requires_vehicle', 'Kategori sudah dipakai pada izin, sehingga aturan kendaraan tidak dapat diubah.');
            }

            if (isset($data['custom_color'])) {
                $data['custom_color'] = strtoupper($data['custom_color']);
            }

            $locked->fill(array_intersect_key(
                $data,
                array_flip(['name', 'description', 'custom_color', 'requires_vehicle', 'is_active']),
            ))->save();

            return $locked;
        });
    }

    /** Deletes an unused category, otherwise deactivates it. */
    public function destroy(GoodsCategory $category): bool
    {
        return DB::transaction(function () use ($category): bool {
            $locked = GoodsCategory::query()->lockForUpdate()->findOrFail($category->id);

            if ($this->isUsed($locked)) {
                $locked->update(['is_active' => false]);

                return false;
            }

            $locked->delete();

            return true;
        });
    }

    private function isUsed(GoodsCategory $category): bool
    {
        return DB::table('goods_permits')
            ->join('permits', 'permits.id', '=', 'goods_permits.permit_id')
            ->where('goods_permits.category_id', $category->id)
            ->whereNull('permits.deleted_at')
            ->exists();
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }
}

