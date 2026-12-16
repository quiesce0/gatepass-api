<?php

namespace Database\Seeders;

use App\Models\GoodsCategory;
use Illuminate\Database\Seeder;

class GoodsCategorySeeder extends Seeder
{
    private const CATEGORIES = [
        ['Sampel Produk', 'Kebutuhan CS, QC, dan R&D', '#2563EB', false],
        ['Mesin & Peralatan Teknik', 'Mesin, spare part, dan alat kerja teknis', '#D97706', false],
        ['Limbah Produksi', 'Tong, ember, plastik FG, palet, dan karton bekas', '#16A34A', false],
        ['Barang Pribadi', 'Milik pribadi, belanjaan, atau sampel dari luar', '#9333EA', false],
        ['Peralatan Kantor', 'Perangkat IT, ATK, dokumen, dan inventaris kantor', '#0891B2', false],
        ['Kendaraan', 'Wajib melengkapi nomor polisi dan nama pengemudi', '#E11D48', true],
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
