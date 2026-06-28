<?php

namespace Database\Seeders;

use App\Models\ApplicationSetting;
use Illuminate\Database\Seeder;

class ApplicationSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ApplicationSetting::updateOrCreate(
            ['id' => 1],
            [
                'appname' => 'WMS',
                'warehouse' => 'Warehouse Name',
                'address' => 'Tayud Consolasion, Cebu, Philippines',
                'phone' => '+63 (32) 345-6789',
                'website' => 'www.app.com',
            ]
        );
    }
}
