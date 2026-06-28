<?php

namespace App\Http\Controllers\WMS\Inbound;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\Wms\Views\ViewWmInventoryrecord;
use App\Models\Wms\Views\ViewWmMovementpending;
use App\Models\Wms\WmMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PutAwayController extends Controller
{
    public function index(Request $request): Response
    {
        $warehouseId = $request->user()->warehouse_id;

        // Use the view model to query data
        $items = ViewWmInventoryrecord::where('warehouse_id', $warehouseId)
            ->where('locationtype', 'RECEIVING')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('wm_movement as mh')
                    ->whereRaw('mh.inventory_id = view_wm_inventoryrecord.inventory_id')
                    ->where('mh.movementcode', 'PA')
                    ->whereRaw('mh.receiptdetail_id = view_wm_inventoryrecord.receiptdetail_id');
            })
            ->select([
                'warehouse_id',
                'inventory_id',
                'labelno',
                'itemcode',
                'description',
                DB::raw('CAST(quantity AS UNSIGNED) as quantity'),
                'lotnum',
                'quantityuom',
                'manufacturingdate',
                'expirydate',
                'status',
                'receiptno',
                'created_at',
                'supname',
                'receiptdetail_id',
                'label_id',
                'location_id',
                'receiptdate',
                'total_unitweight',
                DB::raw("(SELECT loccode FROM wm_location WHERE id = location_id LIMIT 1) as location"),

            ])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($item) {
                // Cast quantity to integer
                $item->quantity = (int) $item->quantity;
                return $item;
            });
        return Inertia::render('WMS/inbound/put-away/index', [
            'masterlist' => $items,
        ]);
    }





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
                'total_unitweight',
                'lotnum',
                'manufacturingdate',
                'expirydate',
                DB::raw('CAST(moveqty AS UNSIGNED) as moveqty'),
                DB::raw('inventory_status as inventorystatus'),
                DB::raw('locationfrom_code as locationto'),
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

        return Inertia::render('WMS/inbound/put-away-confirm/index', [
            'masterlist' => $items,
        ]);
    }

    // Cancel route
    public function getToCancelItems(Request $request)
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
                'total_unitweight',
                'lotnum',
                'manufacturingdate',
                'expirydate',
                DB::raw('CAST(moveqty AS UNSIGNED) as moveqty'),
                DB::raw('inventory_status as inventorystatus'),
                DB::raw('locationfrom_code as locationto'),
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


        return Inertia::render('WMS/inbound/put-away-cancel/index', [
            'masterlist' => $items,
        ]);
    }
    /**
     * Confirm putaway batch (API endpoint)
     */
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
            $createdBy = $request->input('batch_items.0.createdby', Auth::user()->name);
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

            Audit::create([
                'user_type' => get_class(Auth::user()),
                'user_id' => Auth::id(),
                'event' => 'confirm',
                'auditable_type' => WmMovement::class,
                'auditable_id' => $batchItems[0]['id'] ?? null,
                'old_values' => null,
                'new_values' => ['batch_items' => $batchItems],
                'url' => request()->fullUrl(),
                'user_agent' => request()->userAgent(),
                'ip_address' => request()->ip(),
            ]);

            return redirect()->back()->with('success', 'Putaway Batch confirmed successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->withErrors(['error' => 'Error confirming putaway batch: ' . $e->getMessage()]);
        }
    }
    /**
     * Delete putaway batches (API endpoint) using Eloquent
     */
    public function deleteBatches(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|min:1',
            'warehouse_id' => 'required|integer|min:1',
        ]);

        $warehouseId = $request->input('warehouse_id');
        $ids = $request->input('ids');

        // Use Eloquent to delete
        $deletedCount = WmMovement::where('warehouse_id', $warehouseId)
            ->where('movementcode', 'PA')
            ->whereIn('id', $ids)
            ->delete();

        if ($deletedCount > 0) {
            return redirect()->back()->with('success', "$deletedCount batch(es) deleted successfully.");
        }

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'delete',
            'auditable_type' => WmMovement::class,
            'auditable_id' => null,
            'old_values' => ['ids' => $ids, 'warehouse_id' => $warehouseId],
            'new_values' => null,
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->back()->withErrors(['error' => 'No matching batches found for the given IDs and warehouse.']);
    }

    public function autoPutaway(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.inventory_id' => 'required|integer',
            'items.*.warehouse_id' => 'required|integer',
            'items.*.location_id' => 'required|integer',
        ]);

        $user = $request->user();
        $username = $user->username ?? $user->name ?? 'system';

        try {
            DB::beginTransaction();

            foreach ($request->input('items') as $item) {
                DB::select('CALL sproc_wm_autoputaway(?, ?, ?, ?)', [
                    $item['location_id'],
                    $username,
                    $item['warehouse_id'],
                    $item['inventory_id'],
                ]);
            }

            DB::commit();

            Audit::create([
                'user_type' => get_class(Auth::user()),
                'user_id' => Auth::id(),
                'event' => 'auto_putaway',
                'auditable_type' => WmMovement::class,
                'auditable_id' => $request->input('items')[0]['inventory_id'] ?? null,
                'old_values' => null,
                'new_values' => ['items' => $request->input('items')],
                'url' => request()->fullUrl(),
                'user_agent' => request()->userAgent(),
                'ip_address' => request()->ip(),
            ]);

            return redirect()->back()->with('success', 'Auto Putaway completed successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()->withErrors([
                'error' => 'Error during Auto Putaway: ' . $e->getMessage(),
            ]);
        }
    }
}
