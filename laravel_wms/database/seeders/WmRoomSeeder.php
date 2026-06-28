<?php

namespace Database\Seeders;

use App\Models\Wms\WmRoom;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class WmRoomSeeder extends Seeder
{
    public function run(): void
    {
        $roomCodes = range('A', 'J');

        foreach ($roomCodes as $code) {
            $room = WmRoom::firstOrCreate(
                [
                    'warehouse_id' => 2,
                    'code' => $code,
                ],
                [
                    'uuid' => (string) Str::uuid(),
                    'description' => 'Room ' . $code,
                    'status' => 'A',
                    'createdby' => 'system',
                ]
            );

            $room->update([
                'description' => 'Room ' . $code,
                'status' => 'A',
                'updatedby' => 'system',
            ]);
        }
    }
}
