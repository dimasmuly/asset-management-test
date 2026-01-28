<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Location;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $categories = collect([
            ['name' => 'Laptop', 'description' => 'Perangkat laptop'],
            ['name' => 'Monitor', 'description' => 'Layar monitor'],
            ['name' => 'Furniture', 'description' => 'Meja dan kursi'],
        ])->map(function ($data) {
            return AssetCategory::create($data);
        });

        $locations = collect([
            ['name' => 'Gudang Pusat', 'code' => 'WH-CENTER', 'description' => 'Gudang utama'],
            ['name' => 'Kantor Jakarta', 'code' => 'OF-JKT', 'description' => 'Kantor Jakarta'],
            ['name' => 'Kantor Bandung', 'code' => 'OF-BDG', 'description' => 'Kantor Bandung'],
        ])->map(function ($data) {
            return Location::create($data);
        });

        $statuses = ['available', 'in_use', 'maintenance', 'retired'];

        for ($i = 1; $i <= 10; $i++) {
            Asset::create([
                'name' => 'Asset ' . $i,
                'code' => 'AST-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'asset_category_id' => $categories->random()->id,
                'location_id' => $locations->random()->id,
                'status' => $statuses[array_rand($statuses)],
                'purchase_date' => now()->subDays(rand(30, 365)),
                'purchase_price' => rand(1_000_000, 20_000_000),
                'notes' => null,
            ]);
        }
    }
}
