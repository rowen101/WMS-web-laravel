<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PODetailsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $poDetails = [
            // PO-2024-001 details
            [
                'poheader_id' => 1,
                'itemmaster_id' => 1,
                'description' => 'Laptop Computer - Dell Inspiron',
                'qtypo' => 10.00000000,
                'qtyuom' => 'PCS',

            ],
            [
                'poheader_id' => 1,
                'itemmaster_id' => 2,
                'description' => 'Wireless Mouse - Logitech',
                'qtypo' => 25.00000000,
                'qtyuom' => 'PCS',

            ],

            // PO-2024-002 details
            [
                'poheader_id' => 2,
                'itemmaster_id' => 3,
                'description' => 'Office Chair - Ergonomic',
                'qtypo' => 15.00000000,
                'qtyuom' => 'PCS',

            ],
            [
                'poheader_id' => 2,
                'itemmaster_id' => 4,
                'description' => 'Desk Lamp - LED',
                'qtypo' => 20.00000000,
                'qtyuom' => 'PCS',

            ],

            // PO-2024-003 details
            [
                'poheader_id' => 3,
                'itemmaster_id' => 5,
                'description' => 'Industrial Printer - HP LaserJet',
                'qtypo' => 5.00000000,
                'qtyuom' => 'PCS',

            ],
            [
                'poheader_id' => 3,
                'itemmaster_id' => 1,
                'description' => 'Laptop Computer - Dell Inspiron',
                'qtypo' => 8.00000000,
                'qtyuom' => 'PCS',

            ],

            // PO-2024-004 details
            [
                'poheader_id' => 4,
                'itemmaster_id' => 2,
                'description' => 'Wireless Mouse - Logitech',
                'qtypo' => 50.00000000,
                'qtyuom' => 'PCS',

            ],
            [
                'poheader_id' => 4,
                'itemmaster_id' => 3,
                'description' => 'Office Chair - Ergonomic',
                'qtypo' => 30.00000000,
                'qtyuom' => 'PCS',

            ],

            // PO-2024-005 details
            [
                'poheader_id' => 5,
                'itemmaster_id' => 4,
                'description' => 'Desk Lamp - LED',
                'qtypo' => 100.00000000,
                'qtyuom' => 'PCS',

            ],
            [
                'poheader_id' => 5,
                'itemmaster_id' => 5,
                'description' => 'Industrial Printer - HP LaserJet',
                'qtypo' => 12.00000000,
                'qtyuom' => 'PCS',
            ]
        ];

        DB::table('wm_podetail')->insert($poDetails);
    }
}
