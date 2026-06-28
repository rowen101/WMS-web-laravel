<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wms\Views\ViewWmCyclecount;
use App\Models\Wms\Views\ViewWmInventoryrecord;
use App\Models\Wms\Views\ViewWmIteminventory;
use App\Models\Wms\WmInventory;
use Illuminate\Support\Facades\DB;

use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function cycleCountSearch(Request $request)
    {
        $labelNo = trim((string)$request->query('labelno', ''));
        if ($labelNo === '') {
            return response()->json(['message' => 'labelno is required'], 400);
        }

        $warehouseId = $request->user()->warehouse_id ?? null;
        if (!$warehouseId) {
            return response()->json(['message' => 'Warehouse not set for user'], 400);
        }

        $row = ViewWmCyclecount::query()
            ->where('warehouse_id', $warehouseId)
            ->where('labelno', $labelNo)
            ->first();

        if (!$row) {
            return response()->json(['message' => 'Label not found'], 404);
        }

        return response()->json([
            'inventory_id' => (int)$row->inventory_id,
            'warehouse_id' => (int)$row->warehouse_id,
            'labelno' => $row->labelno,
            'itemcode' => $row->ItemCode ?? null,
            'description' => $row->description ?? null,
            'quantity' => $row->quantity !== null ? (float)$row->quantity : 0,
            'quantityuom' => $row->quantityuom ?? null,
            'loccode' => $row->loccode ?? null,
            'locationtype' => $row->locationtype ?? null,
        ]);
    }

    public function cycleCountUpdate(Request $request)
    {
        try {
            $validated = $request->validate([
                'inventory_id' => 'required|integer',
                'warehouse_id' => 'required|integer',
                'quantity' => 'required|numeric|min:0',
            ]);

            $userWarehouseId = $request->user()->warehouse_id ?? null;
            if ($userWarehouseId && (int)$validated['warehouse_id'] !== (int)$userWarehouseId) {
                return response()->json(['message' => 'Warehouse mismatch'], 403);
            }

            $inventory = WmInventory::query()
                ->where('id', $validated['inventory_id'])
                ->where('warehouse_id', $validated['warehouse_id'])
                ->first();

            if (!$inventory) {
                return response()->json(['message' => 'Inventory not found'], 404);
            }

            $updatedBy = $request->user()->name ?? 'API';
            $qty = (float)$validated['quantity'];

            //$inventory->quantity = $qty;
            $inventory->cyclecountqty = $qty;
            $inventory->updatedby = $updatedBy;
            $inventory->save();

            return response()->json([
                'message' => 'Cycle Count Successfully Set!',
                'inventory_id' => (int)$inventory->id,
                'warehouse_id' => (int)$inventory->warehouse_id,
                'quantity' => (float)$inventory->cyclecountqty,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Failed to update cycle count',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

   public function ItemInventory(Request $request)
{
    $query = $request->input('query');

    if (!$query) {
        return response()->json([]);
    }

    $warehouseId = $request->user()->warehouse_id ?? null;
    if (!$warehouseId) {
        return response()->json(['message' => 'Warehouse not set for user'], 400);
    }

    $row = ViewWmIteminventory::query()
        ->join('wm_itemmaster', 'wm_itemmaster.id', '=', 'view_wm_iteminventory.itemmaster_id')
        // Specify table here too just to be safe
        ->where('view_wm_iteminventory.warehouse_id', $warehouseId)
        ->where(function($q) use ($query) {
            $q->where('wm_itemmaster.itemcode', 'LIKE', "%{$query}%")
              ->orWhere('view_wm_iteminventory.description', 'LIKE', "%{$query}%")
              ->orWhere('wm_itemmaster.handlingunitbarcode', 'LIKE', "%{$query}%")
              ->orWhere('wm_itemmaster.eachbarcode', 'LIKE', "%{$query}%");
        })
        ->select([
            'view_wm_iteminventory.*',
            'wm_itemmaster.*',
            // Added wm_inventory.warehouse_id prefix below
            DB::raw("IFNULL((SELECT SUM(quantity) from wm_inventory
                       INNER JOIN wm_location ON wm_location.id = wm_inventory.location_id
                       where itemmaster_id = wm_itemmaster.id
                       AND quantityuom = wm_itemmaster.handlingunit
                       AND wm_inventory.warehouse_id = {$warehouseId}
                       AND wm_location.locationtype ='BULKSTORAGE'), 0) as bulkstorage_inventoryonhand"),

            DB::raw("IFNULL((SELECT SUM(quantity) from wm_inventory
                       INNER JOIN wm_location ON wm_location.id = wm_inventory.location_id
                       where itemmaster_id = wm_itemmaster.id
                       AND quantityuom = wm_itemmaster.handlingunit
                       AND wm_inventory.warehouse_id = {$warehouseId}
                       AND wm_location.locationtype ='CASEPICK'), 0) as casepick_inventoryonhand"),

            // Added wm_movement.warehouse_id prefix below
            DB::raw("IFNULL((SELECT SUM(moveqty) from wm_movement
                       INNER JOIN wm_inventory ON wm_inventory.id = wm_movement.inventory_id
                       INNER JOIN wm_location ON wm_location.id = wm_movement.locationto_id
                       where wm_inventory.itemmaster_id = wm_itemmaster.id
                       AND wm_movement.moveuom = wm_itemmaster.handlingunit
                       AND wm_movement.warehouse_id = {$warehouseId}
                       AND wm_location.locationtype ='CASEPICK'), 0) as inventoryincoming")
        ])
        ->first();

    if (!$row) {
        return response()->json(['message' => 'Item not found'], 404);
    }

    return response()->json([
        'itemcode' => $row->ItemCode ?? null,
        'description' => $row->description ?? null,
        'handlingunit' => $row->handlingunit ?? null,
        'shelflife' => $row->shelflife ?? null,
        'handlingunitbarcode' => $row->handlingunitbarcode ?? null,
        'eachbarcode' => $row->eachbarcode ?? null,
        'quantity' => $row->Inventory !== null ? (float)$row->Inventory : 0,
        'quantityuom' => $row->quantityuom ?? null,
        'safestocklevel' => $row->safestocklevel !== null ? (float)$row->safestocklevel : 0,
        'stock_restriction' => $this->getStockRestrictionLabel($row->stockrestriction ?? null),
        'bulkstorage_inventoryonhand' => (float)($row->bulkstorage_inventoryonhand ?? 0),
        'casepick_inventoryonhand' => (float)($row->casepick_inventoryonhand ?? 0),
        'inventoryincoming' => (float)($row->inventoryincoming ?? 0),
    ]);
}

    private function getStockRestrictionLabel($code)
    {
        return match($code) {
            'M' => 'Manufacture',
            'E' => 'Expiry',
            default => null,
        };
    }
}
