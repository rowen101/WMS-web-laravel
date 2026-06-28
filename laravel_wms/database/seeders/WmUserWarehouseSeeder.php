<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WmUserWarehouseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing data
        DB::table('wm_userwarehouse')->truncate();

        // Insert sample user warehouse rights
        DB::table('wm_userwarehouse')->insert([
            [
                'uuid' => \Illuminate\Support\Str::uuid(),
                'user_id' => 1,
                'warehouse_id' => 1,
                'status' => 'A',
            ],
            [
                'uuid' => \Illuminate\Support\Str::uuid(),
                'user_id' => 2,
                'warehouse_id' => 1,
                'status' => 'A',
            ],
            [
                'uuid' => \Illuminate\Support\Str::uuid(),
                'user_id' => 1,
                'warehouse_id' => 2,
                'status' => 'A',
            ],
            [
                'uuid' => \Illuminate\Support\Str::uuid(),
                'user_id' => 2,
                'warehouse_id' => 2,
                'status' => 'A',
            ],
        ]);
    }
}
