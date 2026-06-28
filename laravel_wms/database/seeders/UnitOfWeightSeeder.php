<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Wms\UnitOfWeight;
use Illuminate\Support\Str;

class UnitOfWeightSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {


        // List of common weight units
        $units = [
            ['warehouse_id' => 1, 'description' => 'Milligram', 'short_desc' => 'mg'],
            ['warehouse_id' => 1, 'description' => 'Gram', 'short_desc' => 'g'],
            ['warehouse_id' => 1, 'description' => 'Kilogram', 'short_desc' => 'kg'],
            ['warehouse_id' => 1, 'description' => 'Metric Ton', 'short_desc' => 't'],
            ['warehouse_id' => 1, 'description' => 'Ounce', 'short_desc' => 'oz'],
            ['warehouse_id' => 1, 'description' => 'Pound', 'short_desc' => 'lb'],
            ['warehouse_id' => 1, 'description' => 'Stone', 'short_desc' => 'st'],
            ['warehouse_id' => 1, 'description' => 'Short Ton (US)', 'short_desc' => 'ton (US)'],
            ['warehouse_id' => 1, 'description' => 'Long Ton (UK)', 'short_desc' => 'ton (UK)'],
            ['warehouse_id' => 1, 'description' => 'Carat', 'short_desc' => 'ct'],
            ['warehouse_id' => 1, 'description' => 'Grain', 'short_desc' => 'gr'],
        ];

        foreach ($units as $unit) {
            UnitOfWeight::create([
                'uuid' => Str::uuid(),
                'warehouse_id' => $unit['warehouse_id'],
                'description' => $unit['description'],
                'short_desc' => $unit['short_desc'],
            ]);
        }
         $this->command->info('Unit of weights seeded successfully!');
    }
}
