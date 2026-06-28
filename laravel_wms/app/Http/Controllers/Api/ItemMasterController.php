<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wms\WmItemmaster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ItemMasterController extends Controller
{
    public function index(Request $request)
    {

        $query = $request->input('query');

        if (!$query) {
            return response()->json([]);
        }

        $warehouseId = $request->user()->warehouse_id ?? null;
        if (!$warehouseId) {
            return response()->json(['message' => 'Warehouse not set for user'], 400);
        }

        $row = WmItemmaster::query()
            ->where('warehouse_id', $warehouseId)
            ->where(function ($q) use ($query) {
                $q->where('itemcode', 'LIKE', "%{$query}%")
                    ->orWhere('description', 'LIKE', "%{$query}%")
                    ->orWhere('handlingunitbarcode', 'LIKE', "%{$query}%")
                    ->orWhere('eachbarcode', 'LIKE', "%{$query}%");
            })
            ->first();

        if (!$row) {
            return response()->json(['message' => 'Item not found'], 404);
        }

        return response()->json([

            'itemcode' => $row->itemcode ?? null,
            'description' => $row->description ?? null,
            'handlingunit' => $row->handlingunit ?? null,
            'shelflife' => $row->shelflife ?? null,
            'handlingunitbarcode' => $row->handlingunitbarcode ?? null,
            'eachbarcode' => $row->eachbarcode ?? null,
            'safestocklevel' => $row->safestocklevel !== null ? (float)$row->safestocklevel : 0,
            'stock_restriction' => $this->getStockRestrictionLabel($row->stockrestriction) ?? null,

        ]);
    }

    private function getStockRestrictionLabel($code)
    {
        return match ($code) {
            'M' => 'Manufacture',
            'E' => 'Expiry',
            default => null,
        };
    }


   public function getItemCaseReplenishment(Request $request)
{
    $warehouseID = $request->user()->warehouse_id ?? null;
    if (!$warehouseID) {
        return response()->json(['message' => 'Warehouse not set for user'], 400);
    }

    $items = DB::table('wm_itemmaster')
        ->select(
            'wm_itemmaster.id',
            'wm_itemmaster.itemcode',
            'wm_itemmaster.description',
            'wm_itemmaster.handlingunit',
            'wm_itemmaster.salvagedays',
            'wm_itemmaster.stockrestriction',
            'wm_itemmaster.eachuom',
            'wm_itemmaster.eachqtyperhandlingunit',
            'wm_itemmaster.minreplenishmentlvl',
            'wm_itemmaster.maxreplenishmentqty',
            'wm_itemmaster.eachhureplenishmentqty',
            'wm_itemmaster.caselocation',
            'wm_itemmaster.eachlocation',

            // Subquery for casepickqty
            DB::raw("(SELECT COALESCE(SUM(view_wm_inventoryrecord.quantity), 0)
                      FROM view_wm_inventoryrecord
                      WHERE wm_itemmaster.id = view_wm_inventoryrecord.itemmaster_id
                        AND view_wm_inventoryrecord.locationtype = 'CASEPICK'
                        AND view_wm_inventoryrecord.warehouse_id = '{$warehouseID}'
                        AND view_wm_inventoryrecord.quantityuom = wm_itemmaster.handlingunit
                        AND view_wm_inventoryrecord.daystoexpiry > wm_itemmaster.salvagedays) as casepickqty"),

            // Subquery for storageqty
            DB::raw("(SELECT COALESCE(SUM(view_wm_inventoryrecord.quantity), 0)
                      FROM view_wm_inventoryrecord
                      WHERE wm_itemmaster.id = view_wm_inventoryrecord.itemmaster_id
                        AND view_wm_inventoryrecord.locationtype = 'BULKPICK'
                        AND view_wm_inventoryrecord.warehouse_id = '{$warehouseID}'
                        AND view_wm_inventoryrecord.quantityuom = wm_itemmaster.handlingunit
                        AND view_wm_inventoryrecord.daystoexpiry > wm_itemmaster.salvagedays) as storageqty"),

            // Subquery for incomingcasepickqty
            DB::raw("(SELECT COALESCE(SUM(view_wm_movementpending.moveqty), 0)
                      FROM view_wm_movementpending
                      WHERE wm_itemmaster.id = view_wm_movementpending.itemmaster_id
                        AND view_wm_movementpending.locationto_type = 'CASEPICK'
                        AND view_wm_movementpending.quantityuom = wm_itemmaster.handlingunit
                        AND view_wm_movementpending.warehouse_id = '{$warehouseID}') as incomingcasepickqty")
        )
        ->where('wm_itemmaster.status', '=', 'A')
        ->where('wm_itemmaster.isbatchmanaged', '=', 1)
        ->whereExists(function ($query) use ($warehouseID) {
            $query->select(DB::raw(1))
                ->from('view_wm_inventoryrecord')
                ->whereRaw('wm_itemmaster.id = view_wm_inventoryrecord.itemmaster_id')
                ->where('view_wm_inventoryrecord.locationtype', '=', 'BULKPICK')
                ->where('view_wm_inventoryrecord.warehouse_id', '=', $warehouseID)
                ->whereRaw('view_wm_inventoryrecord.quantityuom = wm_itemmaster.handlingunit')
                ->whereRaw('view_wm_inventoryrecord.daystoexpiry > wm_itemmaster.salvagedays');
        })
        ->whereRaw("(COALESCE((SELECT SUM(quantity)
                     FROM wm_inventory
                     INNER JOIN wm_location ON wm_location.id = wm_inventory.location_id
                     WHERE wm_inventory.itemmaster_id = wm_itemmaster.id
                       AND wm_inventory.quantityuom = wm_itemmaster.handlingunit
                       AND wm_inventory.warehouse_id = '{$warehouseID}'
                       AND wm_location.locationtype = 'CASEPICK'), 0) +
                     COALESCE((SELECT SUM(moveqty)
                     FROM wm_movement
                     INNER JOIN wm_inventory ON wm_inventory.id = wm_movement.inventory_id
                     INNER JOIN wm_location ON wm_location.id = wm_movement.locationto_id
                     WHERE wm_inventory.itemmaster_id = wm_itemmaster.id
                       AND wm_movement.moveuom = wm_itemmaster.handlingunit
                       AND wm_movement.warehouse_id = '{$warehouseID}'
                       AND wm_location.locationtype = 'CASEPICK'), 0)) <= wm_itemmaster.minreplenishmentlvl")
        ->orderBy('wm_itemmaster.description', 'asc')
        ->get();

    return response()->json($items);
}
}
