<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wms\Views\ViewWmMovementpending;
use App\Models\Wms\WmLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PutawayController extends Controller
{
    

    public function getToConfirmItems(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        // Get movement pending items for PA (Put Away)
        $items = ViewWmMovementpending::where('warehouse_id', $warehouseId)
            ->where('movementcode', 'PA')
            ->select([
                DB::raw('movement_id as id'),
                'picklist_id',
                DB::raw("(SELECT inv.receiptdetail_id FROM wm_inventory inv WHERE inv.label_id = view_wm_movementpending.label_id AND inv.warehouse_id = {$warehouseId} LIMIT 1) as receiptdetail_id"),
                'labelno',
                'itemcode',
                'description',
                'moveuom',
                DB::raw('transactionno as receiptno'),
                'lotnum',
                'manufacturingdate',
                'expirydate',
                DB::raw('CAST(moveqty AS UNSIGNED) as moveqty'),
                DB::raw('inventory_status as inventorystatus'),
                'locationto_id',
                DB::raw('locationto_code as locationto'),
                DB::raw('locationto_type as locationtotype'),
                'inventory_id',
                'supcusname',
                'transactiondate',
                'warehouse_id',
                DB::raw("(SELECT wl.locationgroup FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) AS locationgroup"),
                DB::raw("CASE WHEN (SELECT wl.isoverflow FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) = 1 THEN 'Yes' ELSE 'No' END AS isoverflow")
            ])
            ->get()
            ->map(function ($item) {
                $item->moveqty = (int) $item->moveqty;
                return $item;
            });
        return response()->json($items);
    }

    public function confirmBatch(Request $request)
    {
        $request->validate([
            'batch_items' => 'required|array|min:1',
            'batch_items.*.id' => 'required|integer',
            'batch_items.*.warehouse_id' => 'required|integer',
            'batch_items.*.receiptdetail_id' => 'nullable|integer',
            'batch_items.*.receiptno' => 'nullable|string|max:50',
            'batch_items.*.itemcode' => 'required|string|max:50',
            'batch_items.*.moveqty' => 'required|numeric|min:0',
            'batch_items.*.moveuom' => 'required|string|max:10',
            'batch_items.*.lotnum' => 'nullable|string|max:100',
            'batch_items.*.expirydate' => 'nullable|date',
            'batch_items.*.manufacturingdate' => 'nullable|date',
            'batch_items.*.createdby' => 'required|string|max:50',
            'batch_items.*.loccode' => 'required|string|max:50',
        ]);

        try {
            DB::beginTransaction();

            $batchItems = $request->input('batch_items');
            $createdBy = $request->input('batch_items.0.createdby', $request->user()->name);
            $createdDate = now();

            foreach ($batchItems as $batchItem) {
                // Call stored procedure for each item
                DB::select("CALL sproc_100_confirm_Picklist(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,?)", [
                    $batchItem['id'] ?? 0,
                    $batchItem['receiptdetail_id'] ?? 0,
                    $batchItem['warehouse_id'],
                    $batchItem['receiptno'] ?? '',
                    $batchItem['itemcode'],
                    $batchItem['moveqty'] ?? 0,
                    $batchItem['moveqty'] ?? 0, // qtyconfirmed
                    $batchItem['moveuom'],
                    $batchItem['lotnum'] ?? '',
                    $batchItem['expirydate'] ?? null,
                    $batchItem['manufacturingdate'] ?? null,
                    $createdBy,
                    $createdDate,
                    $batchItem['loccode'] ?? ''
                ]);
            }

            DB::commit();

            return response()->json(['success' => 'Putaway Batch confirmed successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['error' => 'Error confirming putaway batch: ' . $e->getMessage()]);
        }
    }
}
