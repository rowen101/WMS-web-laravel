<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wms\Views\ViewWmInventoryrecord;
use Illuminate\Http\Request;
use App\Models\Wms\WmWarehouse;
use App\Models\Wms\WmInventory;
use App\Models\Wms\WmUserWarehouse;
use App\Models\Wms\WmMovement;
use App\Models\Wms\WmReceiptheader;
use App\Models\Wms\WmIssuanceHeader;
use Illuminate\Support\Facades\DB;

class ApiDashboardController extends Controller
{
    public function getStats(Request $request)
    {
        $warehouseId = $request->query('warehouseId') ?? $request->user()->warehouse_id;

        if (!$warehouseId) {
            return response()->json(['message' => 'No warehouse selected'], 400);
        }

        // 1. Total Inventory (Sum of quantity)
        $totalInventory = WmInventory::where('warehouse_id', $warehouseId)->sum('quantity');

        // 2. Near Expiry (Assuming 30 days threshold)
        $nearExpiry = WmInventory::where('warehouse_id', $warehouseId)
            ->whereDate('expirydate', '>=', now())
            ->whereDate('expirydate', '<=', now()->addDays(30))
            ->count();

        // 3. Expired
        $expired = WmInventory::where('warehouse_id', $warehouseId)
            ->whereDate('expirydate', '<', now())
            ->count();

        // 4. Restricted (e.g., status = 'RESTRICTED')
        $restricted = ViewWmInventoryrecord::where('warehouse_id', $warehouseId)
            ->where('locationtype', 'RESTRICTED') // Adjust status value as needed
            ->count();

        // 5. Damaged Stock
        $damaged = ViewWmInventoryrecord::where('warehouse_id', $warehouseId)
            ->where('locationtype', 'DAMAGED') // Adjust status value as needed
            ->count();

        // 6. Bulk Storage (Example: location type = 'BULK')
        $bulkStorage = DB::table('view_wm_inventoryrecord as inv')
            ->join('wm_location as loc', 'inv.location_id', '=', 'loc.id')
            ->where('inv.warehouse_id', $warehouseId)
            ->where('loc.locationtype', 'BULKSTORAGE')
            ->sum('inv.quantity');

        // 7. Case Pick (Example: location type = 'PICK')
        $casePick = DB::table('view_wm_inventoryrecord as inv')
            ->join('wm_location as loc', 'inv.location_id', '=', 'loc.id')
            ->where('inv.warehouse_id', $warehouseId)
            ->where('loc.locationtype', 'CASEPICK')
            ->sum('inv.quantity');

        // 8. Good Stock (Total - (Damaged + Restricted + Expired))
        $goodStock = $totalInventory - ($damaged + $restricted + $expired);

        $openReceipts = WmReceiptheader::where('warehouse_id', $warehouseId)
            ->where('status', 'O')
            ->count();

        $batchLabeling = WmMovement::where('warehouse_id', $warehouseId)
            ->where('movementcode', 'RR')
            ->count();

        $putAway = WmInventory::join('wm_location as loc', 'wm_inventory.location_id', '=', 'loc.id')
            ->where('loc.warehouse_id', $warehouseId)
            ->where('loc.locationtype', 'RECEIVING')
            ->count();

        $openIssuance = WmIssuanceHeader::where('warehouse_id', $warehouseId)
            ->whereIn('status', ['O', 'P'])
            ->count();

        return response()->json([
            'pending_transactions' => [
                'open_receipts' => $openReceipts,
                'for_batch_labeling' => $batchLabeling,
                'for_put_away' => $putAway,
                'open_issuance' => $openIssuance,
            ],
            'total_inventory' => (int)$totalInventory,
            'good_stock' => (int)$goodStock,
            'near_expiry' => $nearExpiry,
            'expired' => $expired,
            'restricted' => $restricted,
            'damaged' => $damaged,
            'bulk_storage' => (int)$bulkStorage,
            'case_pick' => (int)$casePick,
        ]);
    }

    public function getUserWarehouses(Request $request)
    {
        $userId = $request->user()->id;

        $warehouses = WmUserWarehouse::where('user_id', $userId)
            ->join('wm_warehouse', 'wm_userwarehouse.warehouse_id', '=', 'wm_warehouse.id')
            ->where('wm_userwarehouse.status', 'A') // Assuming 'A' is active
            ->where('wm_warehouse.isactive', 1)
            ->select('wm_warehouse.id', 'wm_warehouse.code', 'wm_warehouse.description')
            ->get();

        return response()->json($warehouses);
    }
}
