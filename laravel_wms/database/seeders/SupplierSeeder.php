<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Wms\WmSupplier;

class SupplierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $suppliers = [
            [
                'warehouse_id' => 1,
                'supcode' => 'SUP001',
                'supname' => 'ABC Electronics Supplier',
                'isactive' => 1,
                'createdby' => 'admin',
                'created_at' => now(),
            ],
            [
                'warehouse_id' => 1,
                'supcode' => 'SUP002',
                'supname' => 'XYZ Manufacturing Co.',
                'isactive' => 1,
                'createdby' => 'admin',
                'created_at' => now(),
            ],
            [
                'warehouse_id' => 2,
                'supcode' => 'SUP003',
                'supname' => 'Global Parts Distributor',
                'isactive' => 1,
                'createdby' => 'admin',
                'created_at' => now(),
            ],
            [
                'warehouse_id' => 1,
                'supcode' => 'SUP004',
                'supname' => 'Tech Components Ltd.',
                'isactive' => 1,
                'createdby' => 'admin',
                'created_at' => now(),
            ],
            [
                'warehouse_id' => 2,
                'supcode' => 'SUP005',
                'supname' => 'Industrial Supply Chain',
                'isactive' => 1,
                'createdby' => 'admin',
                'created_at' => now(),
            ],
        ];

        foreach ($suppliers as $supplier) {
            WmSupplier::create($supplier);
        }
    }
}
