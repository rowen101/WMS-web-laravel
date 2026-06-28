<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Wms\WmWarehouse;

class WarehouseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $warehouses = [
            [
                'code' => 'WH001',
                'description' => 'Main Warehouse - Manila',
                'isactive' => true,
                'createdby' => 'system',
                'warehouse_type' => 'dry'
            ],
            [
                'code' => 'WH002',
                'description' => 'Cold Storage - Baguio',
                'isactive' => true,
                'createdby' => 'system',
                'warehouse_type' => 'cold'
            ],
        ];

        foreach ($warehouses as $warehouse) {
            WmWarehouse::updateOrCreate(
                ['code' => $warehouse['code']],
                $warehouse
            );
        }
    }
}
