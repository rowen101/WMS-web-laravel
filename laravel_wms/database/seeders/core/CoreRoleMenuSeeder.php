<?php

namespace Database\Seeders\core;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CoreRoleMenuSeeder extends Seeder
{
    public function run()
    {
        $menuIds = DB::table('core_menu')->pluck('id');

        $records = $menuIds->map(function ($menuId) {
            return [
                'role_id' => 1, // Default admin role
                'menu_id' => $menuId,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        });

        DB::table('core_rolemenu')->insert($records->toArray());
    }
}
