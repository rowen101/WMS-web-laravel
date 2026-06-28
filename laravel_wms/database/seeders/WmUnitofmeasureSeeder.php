<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WmUnitofmeasureSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $unitOfMeasures = [
            [
                'shortname' => 'PCS',
                'longname' => 'Pieces',
                'uomtype' => 'COUNT',
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now()
            ],
            [
                'shortname' => 'KG',
                'longname' => 'Kilogram',
                'uomtype' => 'WEIGHT',
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now()
            ],
            [
                'shortname' => 'LB',
                'longname' => 'Pound',
                'uomtype' => 'WEIGHT',
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now()
            ],
            [
                'shortname' => 'L',
                'longname' => 'Liter',
                'uomtype' => 'VOLUME',
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now()
            ],
            [
                'shortname' => 'ML',
                'longname' => 'Milliliter',
                'uomtype' => 'VOLUME',
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now()
            ],
            [
                'shortname' => 'M',
                'longname' => 'Meter',
                'uomtype' => 'LENGTH',
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now()
            ],
            [
                'shortname' => 'CM',
                'longname' => 'Centimeter',
                'uomtype' => 'LENGTH',
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now()
            ],
            [
                'shortname' => 'BOX',
                'longname' => 'Box',
                'uomtype' => 'PACKAGE',
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now()
            ],
            [
                'shortname' => 'CTN',
                'longname' => 'Carton',
                'uomtype' => 'PACKAGE',
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now()
            ],
            [
                'shortname' => 'PLT',
                'longname' => 'Pallet',
                'uomtype' => 'PACKAGE',
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now()
            ]
        ];

        DB::table('wm_unitofmeasure')->insert($unitOfMeasures);
    }
}