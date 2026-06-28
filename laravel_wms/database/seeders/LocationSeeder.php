<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Wms\WmLocation;
use App\Models\Wms\WmRoom;

class LocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locations = [
            [
                'warehouse_id' => 1,
                'loccode' => 'A01-01-01',
                'locationgroup' => '0',
                'locationtype' => 'CASEPICK',
                'abccode' => 'F',
                'description' => 'Aisle A, Bay 01, Level 01',
                'batchcapacity' => 10,
                  'putawayorder' => 1,
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now(),
            ],
            [
                'warehouse_id' => 1,
                'loccode' => 'A01-01-02',
                'locationgroup' => '0',
                'locationtype' => 'BULKSTORAGE',
                'abccode' => 'F',
                'description' => 'Aisle A, Bay 01, Level 02',
                'batchcapacity' => 10,
                 'putawayorder' => 1,
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now(),
            ],
            [
                'warehouse_id' => 1,
                'loccode' => 'B01-01-01',
                'locationgroup' => '0',
                'locationtype' => 'RACK',
                'abccode' => 'F',
                'description' => 'Aisle B, Bay 01, Level 01',
                'batchcapacity' => 20,
                 'putawayorder' => 1,
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now(),
            ],
            [
                'warehouse_id' => 1,
                'loccode' => 'WH1SHIPPING',
                'locationgroup' => '0',
                'locationtype' => 'SHIPPING',
                'abccode' => 'F',
                'description' => 'Shipping Dock 01',
                'batchcapacity' => 50,
                 'putawayorder' => 1,
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now(),
            ],
             [
                'warehouse_id' => 2,
                'loccode' => 'WH2SHIPPING',
                'locationgroup' => '0',
                'locationtype' => 'SHIPPING',
                'abccode' => 'F',
                'description' => 'Shipping Dock 02',
                'batchcapacity' => 50,
                 'putawayorder' => 1,
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now(),
            ],
             [
                'warehouse_id' => 1,
                'loccode' => 'WH1RECEIVING',
                'locationgroup' => '0',
                'locationtype' => 'RECEIVING',
                'abccode' => 'F',
                'description' => 'Receiving Dock 01',
                'batchcapacity' => 50,
                 'putawayorder' => 1,
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now(),
            ],
             [
                'warehouse_id' => 2,
                'loccode' => 'WH2RECEIVING',
                'locationgroup' => '0',
                'locationtype' => 'RECEIVING',
                'abccode' => 'F',
                'description' => 'Receiving Dock 02',
                'batchcapacity' => 50,
                 'putawayorder' => 1,
                'isactive' => 1,
                'createdby' => 'system',
                'created_at' => now(),
            ],
        ];

        foreach ($locations as $location) {
            WmLocation::updateOrCreate(
                [
                    'warehouse_id' => $location['warehouse_id'],
                    'loccode' => $location['loccode'],
                ],
                $location
            );
        }

        $roomMap = WmRoom::where('warehouse_id', 2)
            ->where('status', 'A')
            ->pluck('id', 'code')
            ->toArray();

        $roomCodes = range('A', 'J');
        $rowCount = 20;
        $maxLevel = 7;
        $sides = [
            1 => 'Front',
            2 => 'Back',
        ];

        foreach ($roomCodes as $roomCode) {
            $roomId = $roomMap[$roomCode] ?? 0;
            if ($roomId <= 0) {
                continue;
            }

            for ($row = 1; $row <= $rowCount; $row++) {
                foreach ($sides as $sideCode => $sideLabel) {
                    for ($level = 1; $level <= $maxLevel; $level++) {
                        $loccode = sprintf('%s%02d-%02d-%02d', $roomCode, $row, $sideCode, $level);

                        WmLocation::updateOrCreate(
                            [
                                'warehouse_id' => 2,
                                'loccode' => $loccode,
                            ],
                            [
                                'warehouse_id' => 2,
                                'room_id' => $roomId,
                                'loccode' => $loccode,
                                'locationgroup' => '0',
                                'locationtype' => $level === 1 ? 'CASEPICK' : 'BULKSTORAGE',
                                'abccode' => 'F',
                                'description' => sprintf('Room %s Row %02d %s Level %02d', $roomCode, $row, $sideLabel, $level),
                                'batchcapacity' => 10,
                                'putawayorder' => $row,
                                'isactive' => 1,
                                'createdby' => 'system',
                                'updatedby' => 'system',
                            ]
                        );
                    }
                }
            }
        }
    }
}
