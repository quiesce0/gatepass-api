<?php

namespace Database\Seeders;

use App\Models\GoodsCategory;
use Illuminate\Database\Seeder;

class GoodsCategorySeeder extends Seeder
{
    private const CATEGORIES = [
        ['Sample produk', 'CS, QC, R&D', '#2A3F9D', false],
        ['Mesin / Peralatan Teknik', null, '#C2410C', false],
        ['Limbah produksi', 'Tong, ember, plastik FG, pallet, karton bekas', '#4D7C0F', false],
        ['Barang pribadi', 'Belanjaan, sample dari luar', '#BE185D', false],
        ['Peralatan kantor', null, '#0E7490', false],
        ['Kendaraan', 'No. Pol dan Driver', '#B91C1C', true],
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
