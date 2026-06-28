<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wms\WmItemmaster;
use Illuminate\Http\Request;

class ReplenishController extends Controller
{
   public function caseReplenishment(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id ?? null;
        if (!$warehouseId) {
            return response()->json(['message' => 'Warehouse not set for user'], 400);
        }

        $items = WmItemmaster::query()
            ->active()
            ->batchManaged()
            ->hasReplenishmentTargets()
            ->needsReplenishment($warehouseId)
            ->selectRaw('wm_itemmaster.id, wm_itemmaster.itemcode, wm_itemmaster.description, wm_itemmaster.handlingunit, wm_itemmaster.salvagedays, wm_itemmaster.stockrestriction, wm_itemmaster.minreplenishmentlvl, wm_itemmaster.maxreplenishmentqty, wm_itemmaster.caselocation,
                        IFNULL((SELECT SUM(quantity) FROM view_wm_inventoryrecord
                                 WHERE wm_itemmaster.id = view_wm_inventoryrecord.itemmaster_id
                                 AND locationtype = ?
                                 AND warehouse_id = ?
                                 AND quantityuom = wm_itemmaster.handlingunit
                                 AND daystoexpiry > wm_itemmaster.salvagedays), 0) AS casepickqty',
                       ['CASEPICK', $warehouseId])
            ->orderBy('wm_itemmaster.description', 'ASC')
            ->get();

        return response()->json([
            'masterlist' => $items,
        ]);
    }
}
