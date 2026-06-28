<?php

namespace Database\Seeders\core;

use App\Models\Core\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CoreUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $filePath = database_path() . '/seeders/core/seedfiles/CoreUser.json';
        $str = file_get_contents($filePath);
        $json = json_decode(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $str), true);
        foreach ($json as $value) {
            // Idempotent insert/update to avoid duplicate primary key errors
            User::updateOrCreate(
                ['id' => $value['id']],
                [
                    'name' => $value['name'],
                    'email' => $value['email'],
                    'email_verified_at' => $value['emailVerifiedAt'],
                    'password' => Hash::make('123p@ss'),
                    'user_type' => $value['userType'],
                    'member_role' => $value['member_role'],
                    'google_id' => $value['google_id'],
                    'first_name' => $value['firstName'],
                    'last_name' => $value['lastName'],
                    'photo' => $value['photo'],
                    'language' => $value['language'],
                    'status' => $value['status'],
                    'warehouse_id' => $value['warehouse_id'],
                    'tenure' => $value['tenure'],
                    'user_date' => \Carbon\Carbon::now(),
                    'created_by' => 0,
                    'created_at' => \Carbon\Carbon::now(),
                    'updated_at' => \Carbon\Carbon::now(),
                ]
            );
        }
    }
}
