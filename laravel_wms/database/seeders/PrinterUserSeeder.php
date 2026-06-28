<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PrinterUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('wm_printeruser')->updateOrInsert(
            ['user_id' => 1],
            [
                'printer_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
