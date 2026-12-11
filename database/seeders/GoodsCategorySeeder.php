<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GoodsCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ["Sample produk", "CS, QC, R&D", "#2A3F9D", false],
            ["Mesin / Peralatan Teknik", null, "#C2410C", false],
            ["Limbah produksi", "tong, ember, plastik FG, pallet, karton bekas", "#4D7C0F", false],
            ["Barang pribadi", "belanjaan, sample dari luar", "#BE185D", false],
            ["Peralatan kantor", null, "#0E7490", false],
            ["Kendaraan", "No. Pol dan Driver", "#B91C1C", true],
        ];

        foreach ($categories as $i => [$name, $description, $color, $vehicle]) {
            DB::table("goods_categories")->insertOrIgnore([
                "id" => (string) str()->uuid7(), "name" => $name, "description" => $description,
                "default_color" => $color, "requires_vehicle" => $vehicle, "sort_order" => $i + 1,
            ]);
        }
    }
}
