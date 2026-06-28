<?php

namespace App\Http\Controllers\WMS\Storage;

use App\Http\Controllers\Controller;
use App\Models\Wms\WmItemmaster;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class ReplenishController extends Controller
{
    public function caseReplenishment(Request $request)
{
    $warehouseId = $request->user()->warehouse_id ?? null;
    if (!$warehouseId) {
        return response()->json(['message' => 'Warehouse not set for user'], 400);
    }

    $items = WmItemmaster::where('wm_itemmaster.warehouse_id', $warehouseId)
        ->where('wm_itemmaster.status', 'A')
        ->join('wm_inventory', 'wm_itemmaster.id', '=', 'wm_inventory.itemmaster_id')
        ->join('wm_location', 'wm_inventory.location_id', '=', 'wm_location.id')
        ->whereIn('wm_itemmaster.id', function($query) use ($warehouseId) {
            // Subquery to find items with ANY location quantity below minreplenishmentlvl
            $query->select('wi2.itemmaster_id')
                ->from('wm_inventory as wi2')
                ->join('wm_location as wl2', 'wi2.location_id', '=', 'wl2.id')
                ->where('wl2.warehouse_id', $warehouseId)
                ->whereRaw('wi2.quantity < (SELECT minreplenishmentlvl FROM wm_itemmaster WHERE id = wi2.itemmaster_id)');
        })
        ->select(
            'wm_itemmaster.id',
            'wm_itemmaster.itemcode',
            'wm_itemmaster.description',
            'wm_itemmaster.handlingunit',
            'wm_itemmaster.salvagedays',
            'wm_itemmaster.stockrestriction',
            'wm_itemmaster.minreplenishmentlvl',
            'wm_itemmaster.maxreplenishmentqty',
            'wm_itemmaster.caselocation',
            DB::raw('CAST(SUM(CASE WHEN wm_location.locationtype = "CASEPICK" THEN wm_inventory.quantity ELSE 0 END) AS DECIMAL(10,2)) as total_casepick_quantity')
        )
        ->groupBy(
            'wm_itemmaster.id',
            'wm_itemmaster.itemcode',
            'wm_itemmaster.description',
            'wm_itemmaster.handlingunit',
            'wm_itemmaster.salvagedays',
            'wm_itemmaster.stockrestriction',
            'wm_itemmaster.minreplenishmentlvl',
            'wm_itemmaster.maxreplenishmentqty',
            'wm_itemmaster.caselocation'
        )
        ->havingRaw('SUM(CASE WHEN wm_location.locationtype = "CASEPICK" THEN wm_inventory.quantity ELSE 0 END) < wm_itemmaster.minreplenishmentlvl')
        ->orderBy('wm_itemmaster.itemcode')
        ->get()
        ->map(function ($item) {
            return [
                'id' => $item->id,
                'itemcode' => $item->itemcode,
                'description' => $item->description,
                'handlingunit' => $item->handlingunit,
                'salvagedays' => $item->salvagedays,
                'stockrestriction' => $item->stockrestriction,
                'current_quantity' => $item->total_casepick_quantity,
                'minreplenishmentlvl' => $item->minreplenishmentlvl,
                'maxreplenishmentqty' => $item->maxreplenishmentqty,
                'case_location' => $item->caselocation,
                'casepickqty' => $item->total_casepick_quantity,

            ];
        });

    return Inertia::render('WMS/storagemanagement/case-pick-replenishment/index', [
        'masterlist' => $items,
    ]);
}

    public function pieseReplenishment(Request $request)
    {
        return Inertia::render('WMS/storagemanagement/piece-pick-replenishment/index');
    }
}
