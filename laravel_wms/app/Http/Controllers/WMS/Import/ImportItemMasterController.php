<?php

namespace App\Http\Controllers\WMS\Import;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Wms\WmItemmaster;
use App\Models\Wms\WmUnitofmeasure;
use App\Models\Wms\Wm_ImportItemMaster;
use App\Models\Wms\WmWarehouse;

class ImportItemMasterController extends Controller
{
    public function itemMaster(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }

        $data = Wm_ImportItemMaster::where('warehouse_id', $warehouseId)->first();

        return Inertia::render('WMS/import/ItemMaster/index', [
            'data' => $data
        ]);
    }

    public function getColumnConfig(Request $request)
    {
        try {
            $recordModel = $request->all();
            $warehouseId = $recordModel['warehouseId'] ?? $request->input('warehouseId');

            // Map warehouseId (camelCase) to warehouse_id (snake_case)
            $recordModel['warehouse_id'] = $warehouseId;
            unset($recordModel['warehouseId']); // Cleanup

            if (!$warehouseId) {
                 return redirect()->back()->withErrors(['error' => 'Warehouse ID is missing']);
            }

            $existingRecord = Wm_ImportItemMaster::where('warehouse_id', $warehouseId)->first();

            if ($existingRecord) {
                $existingRecord->update($recordModel);
            } else {
                Wm_ImportItemMaster::create($recordModel);
            }

            return redirect()->back()->with('success', 'Column configuration saved successfully');
        } catch (\Exception $ex) {
             return redirect()->back()->withErrors(['error' => 'An error occurred: ' . $ex->getMessage()]);
        }
    }

    public function importItem(Request $request)
    {
        try {
            $rows = $request->input('data');
            $warehouseId = $request->query('warehouseId') ?? $request->user()->warehouse_id;

            if (empty($rows) || !is_array($rows)) {
                return redirect()->back()->withErrors(['message' => 'No data provided']);
            }

            $successCount = 0;


            foreach ($rows as $index => $recordModel) {
                // Ensure warehouse_id is set
                $recordModel['warehouse_id'] = $warehouseId;

                // Validate required fields
                $requiredFields = ['itemcode', 'description', 'status'];
                $missingFields = [];
                foreach ($requiredFields as $field) {
                    if (empty($recordModel[$field]) && $recordModel[$field] !== '0' && $recordModel[$field] !== 0) {
                        $missingFields[] = $field;
                    }
                }

                if (!empty($missingFields)) {

                    return redirect()->back()->with('error', "Row " . ($index + 1) . ": Missing required fields: " . implode(', ', $missingFields));
                }

                // Validate description length
                if (isset($recordModel['description']) && strlen($recordModel['description']) > 100) {

                    return redirect()->back()->with('error', "Row " . ($index + 1) . ": Description value exceeds the maximum allowed length of 100 characters.");
                }

                // Check for duplicate itemcode
                $exists = WmItemmaster::where('itemcode', $recordModel['itemcode'])
                    ->where('warehouse_id', $warehouseId)
                    ->exists();

                if ($exists) {

                    return redirect()->back()->with('error', "Row " . ($index + 1) . ": ItemCode '{$recordModel['itemcode']}' already exists in the database.");
                }

                // Validate handlingunit
                if (!empty($recordModel['handlingunit'])) {
                    $handlingUnitExists = WmUnitofmeasure::where('shortname', $recordModel['handlingunit'])->exists();

                    if (!$handlingUnitExists) {

                        return redirect()->back()->with('error', "Row " . ($index + 1) . ": HandlingUnit '{$recordModel['handlingunit']}' does not exist in wm_unitofmeasure.");
                    }
                }

                // Validate eachuom
                if (!empty($recordModel['eachuom'])) {
                    $eachuomExists = WmUnitofmeasure::where('shortname', $recordModel['eachuom'])->exists();

                    if (!$eachuomExists) {

                        return redirect()->back()->with('error', "Row " . ($index + 1) . ": Eachuom '{$recordModel['eachuom']}' does not exist in wm_unitofmeasure.");
                    }
                }

                // Set additional fields
                $data = [
                    'warehouse_id' => $recordModel['warehouse_id'],
                    'itemcode' => $recordModel['itemcode'],
                    'referencecode' => $recordModel['referencecode'] ?? null,
                    'description' => $recordModel['description'],
                    'shortdesc' => $recordModel['shortdesc'] ?? null,
                    'type' => $recordModel['type'] ?? null,
                    'handlingunit' => $recordModel['handlingunit'],
                    'abccode' => $recordModel['abccode'],
                    'unitcost' => $recordModel['unitcost'] ?? 0,
                    'safestocklevel' => $recordModel['safestocklevel'] ?? 0,
                    'shelflife' => $recordModel['shelflife'] ?? 0,
                    'shelflifeunit' => $recordModel['shelflifeunit'] ?? null,
                    'salvagedays' => $recordModel['salvagedays'] ?? 0,
                    'stockrestriction' => $recordModel['stockrestriction'] ?? 'N',
                    'lotformat' => $recordModel['lotformat'] ?? null,
                    'lotformatdate' => $recordModel['lotformatdate'] ?? null,
                    'batchfindstrategy' => $recordModel['batchfindstrategy'] ?? 'FIFO',
                    'unitqtyperbatch' => $recordModel['unitqtyperbatch'] ?? 1,
                    'eachuom' => $recordModel['eachuom'],
                    'eachqtyperhandlingunit' => $recordModel['eachqtyperhandlingunit'] ?? 1,
                    'handlingunitbarcode' => $recordModel['handlingunitbarcode'] ?? null,
                    'eachbarcode' => $recordModel['eachbarcode'] ?? null,
                    'unitcontentuom' => $recordModel['unitcontentuom'] ?? null,
                    'unitcontentqty' => $recordModel['unitcontentqty'] ?? null,
                    'unitvolume' => $recordModel['unitvolume'] ?? 0,
                    'unitweight' => $recordModel['unitweight'] ?? 0,
                    'minreplenishmentlvl' => $recordModel['minreplenishmentlvl'] ?? 0,
                    'maxreplenishmentqty' => $recordModel['maxreplenishmentqty'] ?? 0,
                    'eachreplenishmentlvl' => $recordModel['eachreplenishmentlvl'] ?? 0,
                    'eachhureplenishmentqty' => $recordModel['eachhureplenishmentqty'] ?? 0,
                    'caselocation' => $recordModel['caselocation'] ?? null,
                    'eachlocation' => $recordModel['eachlocation'] ?? null,
                    'isbatchmanaged' => $recordModel['isbatchmanaged'] ?? 0,
                    'createdby' => $recordModel['createdby'] ?? ($request->user()->username ?? 'system'),
                    'created_at' => now(),
                    'status' => $recordModel['status'] ?? 'A',
                ];

                // Add to context and save
                WmItemmaster::create($data);
                $successCount++;
            }



            return redirect()->back()->with('success', "Import successful: $successCount items created.");

        } catch (\Exception $ex) {
     
            return redirect()->back()->with('error', 'An error occurred while processing your request: ' . $ex->getMessage());
        }
    }
}
