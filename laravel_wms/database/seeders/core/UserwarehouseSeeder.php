<?php
namespace Database\Seeders\core;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserWarehouseSeeder extends Seeder
{
    public function run()
    {
        $userwarehouses = [
            [
                'user_id' => 1,
                'warehouse_id' => 1,
                'status' => 'A',
                'uuid' => Str::uuid(),
            ]
        ];

        foreach ($userwarehouses as $userwarehouse) {
            // Idempotent upsert based on unique branch_name to avoid duplicate key errors
            DB::table('wm_userwarehouse')->updateOrInsert(
                ['user_id' => $userwarehouse['user_id'], 'warehouse_id' => $userwarehouse['warehouse_id']],
                [
                    'uuid' => $userwarehouse['uuid'],
                    'user_id' => $userwarehouse['user_id'],
                    'warehouse_id' => $userwarehouse['warehouse_id'],
                    'status' => $userwarehouse['status'],
                    'updated_at' => now(),
                ]
            );
        }
    }
}
