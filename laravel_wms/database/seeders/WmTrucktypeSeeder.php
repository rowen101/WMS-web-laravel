<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WmTrucktypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $truckTypes = [
            [
                'typecode' => 'SMALL',
                'description' => 'Small Truck',
                'handlingweight' => 1000.00,
                'handlingvolume' => 10.00,
                'sortorder' => 1,
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now()
            ],
            [
                'typecode' => 'MEDIUM',
                'description' => 'Medium Truck',
                'handlingweight' => 5000.00,
                'handlingvolume' => 25.00,
                'sortorder' => 2,
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now()
            ],
            [
                'typecode' => 'LARGE',
                'description' => 'Large Truck',
                'handlingweight' => 10000.00,
                'handlingvolume' => 50.00,
                'sortorder' => 3,
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now()
            ],
            [
                'typecode' => 'TRAILER',
                'description' => 'Trailer Truck',
                'handlingweight' => 25000.00,
                'handlingvolume' => 100.00,
                'sortorder' => 4,
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now()
            ],
            [
                'typecode' => 'VAN',
                'description' => 'Delivery Van',
                'handlingweight' => 500.00,
                'handlingvolume' => 5.00,
                'sortorder' => 5,
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now()
            ]
        ];

        DB::table('wm_trucktype')->insert($truckTypes);
    }
}