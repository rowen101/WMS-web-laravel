<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Database\Seeders\core\CoreMenuSeeder;
use Database\Seeders\core\CoreUseMenuSeeder;
use Database\Seeders\core\CoreUserSeeder;
use Database\Seeders\core\CoreRoleSeeder;
use Database\Seeders\core\UserWarehouseSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // Core application seeders (must run first)
            CoreRoleSeeder::class,
            CoreUserSeeder::class,
            CoreMenuSeeder::class,
            CoreUseMenuSeeder::class,
            WarehouseSeeder::class,
            WmWarehouseSettingSeeder::class,
            UserWarehouseSeeder::class,
            // WMS specific seeders
            UnitOfWeightSeeder::class,
            WmTransactionCodeSeeder::class,
            WmUnitofmeasureSeeder::class,
            WmTrucktypeSeeder::class,
            WarehouseSeeder::class,
            ItemMasterSeeder::class,
            SupplierSeeder::class,
            CustomerSeeder::class,
            WmRoomSeeder::class,
            LocationSeeder::class,
            POHeaderSeeder::class,
            PODetailsSeeder::class,
            WmUserWarehouseSeeder::class,
            PrinterUserSeeder::class,
            ApplicationSettingSeeder::class,
        ]);
    }
}
