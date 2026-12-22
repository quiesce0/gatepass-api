<?php

namespace Database\Seeders;

use App\Models\GoodsCategory;
use Illuminate\Database\Seeder;

class GoodsCategorySeeder extends Seeder
{
    private const CATEGORIES = [
        ['Sampel Produk', 'Kebutuhan CS, QC, dan R&D', '#0EA5E9', false],
        ['Mesin & Peralatan Teknik', 'Mesin, spare part, dan alat kerja teknis', '#F59E0B', false],
        ['Limbah Produksi', 'Tong, ember, plastik FG, palet, dan karton bekas', '#10B981', false],
        ['Barang Pribadi', 'Milik pribadi, belanjaan, atau sampel dari luar', '#EC4899', false],
        ['Peralatan Kantor', 'Perangkat IT, ATK, dokumen, dan inventaris kantor', '#6366F1', false],
        ['Kendaraan', 'Wajib melengkapi nomor polisi dan nama pengemudi', '#F43F5E', true],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $index => [$name, $description, $color, $requiresVehicle]) {
            GoodsCategory::firstOrCreate(['name' => $name], [
                'description' => $description,
                'default_color' => $color,
                'requires_vehicle' => $requiresVehicle,
                'sort_order' => $index + 1,
            ]);
        }
    }
}
