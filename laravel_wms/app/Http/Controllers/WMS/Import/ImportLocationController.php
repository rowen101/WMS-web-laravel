<?php

namespace App\Http\Controllers\WMS\Import;

use App\Http\Controllers\Controller;
use App\Models\Wms\Wm_ImportLocation;
use App\Models\Wms\WmLocation;
use App\Models\Wms\WmLocationGroup;
use App\Models\Wms\WmRoom;
use App\Models\Wms\WmWarehouse;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ImportLocationController extends Controller
{
    public function index(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }

        $data = Wm_ImportLocation::where('warehouse_id', $warehouseId)->first();

        return Inertia::render('WMS/import/location/index', [
            'data' => $data
        ]);
    }

    public function getColumnConfig(Request $request)
    {
        try {
            $recordModel = $request->all();
            $warehouseId = $recordModel['warehouseId'] ?? $request->input('warehouseId');

            $recordModel['warehouse_id'] = $warehouseId;
            unset($recordModel['warehouseId']);

            if (!$warehouseId) {
                return redirect()->back()->withErrors(['error' => 'Warehouse ID is missing']);
            }

            $existingRecord = Wm_ImportLocation::where('warehouse_id', $warehouseId)->first();

            if ($existingRecord) {
                $existingRecord->update($recordModel);
            } else {
                Wm_ImportLocation::create($recordModel);
            }

            return redirect()->back()->with('success', 'Column configuration saved successfully');
        } catch (\Exception $ex) {
            return redirect()->back()->withErrors(['error' => 'An error occurred: ' . $ex->getMessage()]);
        }
    }

    public function importLocation(Request $request)
{
    try {
        $rows = $request->input('data');

        if (!is_array($rows) || empty($rows)) {
            return redirect()->back()->withErrors(['message' => 'No data provided']);
        }

        $successCount = 0;
        $warehouseId = $request->input('warehouse_id') ?? $request->user()->warehouse_id;

        foreach ($rows as $index => $recordModel) {
            // Ensure warehouse_id is set
            $recordModel['warehouse_id'] = $recordModel['warehouse_id'] ?? $warehouseId;

            // Validate description length
            if (isset($recordModel['description']) && strlen($recordModel['description']) > 100) {
                return redirect()->back()->with('error', "Row " . ($index + 1) . ": Description exceeds 100 characters. Process stopped.");
            }

            // Check or create Room
            $room = WmRoom::where('description', $recordModel['room'])->first();

            if (!$room) {
                // Create new room if not exists
                $room = WmRoom::create([
                    'uuid' => Str::uuid(),
                    'warehouse_id' => $recordModel['warehouse_id'],
                    'code' => $recordModel['room_code'] ?? $recordModel['room'], // Use room_code if provided, otherwise use room description
                    'description' => $recordModel['room'],
                    'status' => 'A' // Active status
                ]);
            }

            // Check for duplicate Location Code
            $exists = WmLocation::where('loccode', $recordModel['loccode'])
                ->where('warehouse_id', $recordModel['warehouse_id'])
                ->exists();

            if ($exists) {
                return redirect()->back()->with('error', "Row " . ($index + 1) . ": Location '{$recordModel['loccode']}' already exists. Process stopped.");
            }

             // Check if Location Group exists - allow null or 0 if not exists
            $locationGroupValue = 0;
            if (!empty($recordModel['locationgroup'])) {
                $locationGroupExists = WmLocationGroup::where('code', $recordModel['locationgroup'])->exists();
                if ($locationGroupExists) {
                    $locationGroupValue = $recordModel['locationgroup'];
                }
                // If location group doesn't exist, set to null (or 0 based on your preference)
                // You can change this to 0 if your database column accepts integer 0
            }
            // Set additional fields and save
            $data = [
                'warehouse_id' => $recordModel['warehouse_id'],
                'room_id' => $room->id, // This will be the existing or newly created room's ID
                'loccode' => $recordModel['loccode'],
                'locationgroup' => $locationGroupValue,
                'locationtype' => $recordModel['locationtype'] ?? null,
                'abccode' => $recordModel['abccode'] ?? null,
                'description' => $recordModel['description'],
                'batchcapacity' => $recordModel['batchcapacity'] ?? 0,
                'isactive' => $recordModel['isactive'] ?? 0,
                'islockin' => $recordModel['islockin'] ?? 0,
                'islockout' => $recordModel['islockout'] ?? 0,
                'isoverflow' => $recordModel['isoverflow'] ?? 0,
                'isvirtual' => $recordModel['isvirtual'] ?? 0,
                'drivezone' => $recordModel['drivezone'] ?? null,
                'putawayorder' => $recordModel['putawayorder'] ?? 0,
                'createdby' => $recordModel['createdby'] ?? ($request->user()->username ?? 'system'),
                'created_at' => now(),
            ];

            WmLocation::create($data);
            $successCount++;
        }

        \DB::commit();

        return redirect()->back()->with('success', "Imported $successCount locations successfully.");

    } catch (\Exception $ex) {
        \DB::rollBack();
        return redirect()->back()->with('error', 'An error occurred: ' . $ex->getMessage());
    }
}
}
