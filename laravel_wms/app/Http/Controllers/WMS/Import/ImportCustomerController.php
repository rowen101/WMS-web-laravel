<?php

namespace App\Http\Controllers\WMS\Import;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Wms\Wm_ImportCustomer;
use App\Models\Wms\WmCustomer;
use App\Models\Wms\WmWarehouse;

class ImportCustomerController extends Controller
{
    public function index(Request $request)
    {


        $data = Wm_ImportCustomer::get()->first();

        return Inertia::render('WMS/import/customer/index', [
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

            $existingRecord = Wm_ImportCustomer::where('warehouse_id', $warehouseId)->first();

            if ($existingRecord) {
                $existingRecord->update($recordModel);
            } else {
                Wm_ImportCustomer::create($recordModel);
            }

            return redirect()->back()->with('success', 'Column configuration saved successfully');
        } catch (\Exception $ex) {
            return redirect()->back()->withErrors(['error' => 'An error occurred: ' . $ex->getMessage()]);
        }
    }

    public function importCustomer(Request $request)
    {
        try {
            $rows = $request->input('data');

            if (!is_array($rows) || empty($rows)) {
                return redirect()->back()->withErrors(['message' => 'No data provided']);
            }

            $successCount = 0;
            $warehouseId = $request->input('warehouse_id') ?? $request->user()->warehouse_id;

            \DB::beginTransaction();

            foreach ($rows as $index => $recordModel) {
                // Ensure warehouse_id is set
                $recordModel['warehouse_id'] = $recordModel['warehouse_id'] ?? $warehouseId;

                // Check for duplicate Customer Code
                $exists = WmCustomer::where('cuscode', $recordModel['cuscode'])
                    ->where('warehouse_id', $recordModel['warehouse_id'])
                    ->exists();

                if ($exists) {
                    \DB::rollBack();
                    return redirect()->back()->with('error', "Row " . ($index + 1) . ": Customer '{$recordModel['cuscode']}' already exists. Process stopped.");
                }

                // Create Customer
                $data = [
                    'warehouse_id' => $recordModel['warehouse_id'],
                    'cuscode' => $recordModel['cuscode'],
                    'cusname' => $recordModel['cusname'],
                    'leadtime' => $recordModel['leadtime'],
                    'stockfreshness' => $recordModel['stockfreshness'],
                    'status' => $recordModel['status'],
                    'createdby' => $recordModel['createdby'] ?? ($request->user()->username ?? 'system'),
                    'createdate' => now(),
                ];

                WmCustomer::create($data);
                $successCount++;
            }

            \DB::commit();

            return redirect()->back()->with('success', "Imported $successCount customers successfully.");

        } catch (\Exception $ex) {
            \DB::rollBack();
            return redirect()->back()->with('error', 'An error occurred: ' . $ex->getMessage());
        }
    }
}
