<?php

namespace App\Http\Controllers\WMS\Report;

use App\Http\Controllers\Controller;
use App\Models\Wms\Views\ViewWmGoodsissued;
use App\Models\Wms\Views\ViewWmInventoryrecord;
use App\Models\Wms\Views\ViewWmIteminventory;
use App\Models\Wms\Views\ViewWmItemInventoryPivot;
use App\Models\Wms\Views\ViewWmMovementhistory;
use App\Models\Wms\Views\ViewWmMovementpending;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function batchinfo(Request $request)
    {
        $warehouse_id = $request->user()->warehouse_id;
        if (!$warehouse_id) {
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouse_id = $firstWarehouse ? $firstWarehouse->id : null;
        }
        $list = ViewWmInventoryrecord::where('warehouse_id', $warehouse_id)
            ->select([
                'inventory_id',
                'warehouse_id',
                'labelno',
                'location_id',
                'loccode',
                'locationtype',
                'labeltype',
                'ItemCode',
                'description',
                'quantityuom',
                'lotnum',
                'quantity',
                'manufacturingdate',
                'expirydate',
                'freshness',
                'status',
                'createdby',
                'created_at',
                'referenceno',
                'receipttype',
                'receiptdate',
                'supname',
                'issuanceno',
                'issuancetype',
                'cusname',
                'islock',
                'countmovementpending',
                'qtymovementpending',
                'issuanceheader_id',
                'receiptheader_id',
                'restriction',
                'daystoexpiry',
                'expirymonth',
                'expiryday'
            ])
            ->get();
        return inertia::render("WMS/report/Batchinfo", [
            'list' => $list
        ]);
    }
    public function GoodIssued(Request $request)
    {
        $warehouse_id = $request->user()->warehouse_id;
        if (!$warehouse_id) {
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouse_id = $firstWarehouse ? $firstWarehouse->id : null;
        }
        $list = ViewWmGoodsissued::where('warehouse_id', $warehouse_id)
            ->select([
                'issuancedetail_id',
                'issuanceheader_id',
                'warehouse_id',
                'issuanceno',
                'issuancetype',
                'cuscode',
                'cusname',
                'referenceno',
                'documentno',
                'transdate',
                'duedate',
                'remarks',
                'issuancestatus',
                'tracecode',
                'recordsource',
                'createdby',
                'created_at',
                'updatedby',
                'updated_at',
                'itemmaster_id',
                'ItemCode',
                'description',
                'qtyuom',
                'qtyordered',
                'qtyserved',
                'dispatchheader_id',
                'dispatchno',
                'dispatchdate',
                'waybillno',
                'waybilldate',
                'truckercode',
                'trucktype',
                'driver',
                'plateno',
                'shipmode',
                'deliverydate',
                'departuredate',
                'route',
                'volume',
                'weight',
                'dispatchdocuments',
                'amount',
                'loadingstart',
                'loadingfinish',
                'dispatchremarks',
                'dispatchstatus'
            ])
            ->get();
        return inertia::render(
            "WMS/report/GoodsIssued",
            [
                'list' => $list
            ]
        );
    }
    public function GoodReceived(Request $request)
    {
        $warehouse_id = $request->user()->warehouse_id;

        if (!$warehouse_id) {
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouse_id = $firstWarehouse ? $firstWarehouse->id : null;
        }

        $list = ViewWmInventoryrecord::where('warehouse_id', $warehouse_id)
            ->select([
                'inventory_id',
                'warehouse_id',
                'labelno',
                'location_id',
                'loccode',
                'locationtype',
                'labeltype',
                'ItemCode',
                'description',
                'quantityuom',
                'lotnum',
                'quantity',
                'manufacturingdate',
                'expirydate',
                'freshness',
                'status',
                'createdby',
                'created_at',
                'referenceno',
                'receipttype',
                'receiptdate',
                'supname',
                'issuanceno',
                'issuancetype',
                'cusname',
                'islock',
                'countmovementpending',
                'qtymovementpending',
                'issuanceheader_id',
                'receiptheader_id',
                'restriction',
                'daystoexpiry',
                'expirymonth',
                'expiryday',
                'total_unitweight'
            ])
            ->get();
        return inertia::render(
            "WMS/report/GoodsReceived",
            [
                'list' => $list
            ]
        );
    }
    public function Inventory(Request $request)
    {
        $warehouse_id = $request->user()->warehouse_id;
        if (!$warehouse_id) {
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouse_id = $firstWarehouse ? $firstWarehouse->id : null;
        }
        $list = ViewWmInventoryrecord::where('warehouse_id', $warehouse_id)
            ->get();
        return inertia::render(
            "WMS/report/Inventory",
            [
                'list' => $list
            ]
        );
    }

    public function ItemInventoryPivot(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;
        if (!$warehouseId) {
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }
        $list = ViewWmItemInventoryPivot::where('warehouse_id', $warehouseId)
            ->get();
        return inertia::render(
            "WMS/report/ItemInventoryPivot",
            [
                'list' => $list
            ]
        );
    }
    public function ItemInventory(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;
        if (!$warehouseId) {
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }
        $list = ViewWmInventoryrecord::
            join('wm_itemmaster', 'view_wm_inventoryrecord.itemmaster_id', '=', 'wm_itemmaster.id')
            ->select(['wm_itemmaster.type','wm_itemmaster.abccode','wm_itemmaster.safestocklevel'
            ,'wm_itemmaster.handlingunit','wm_itemmaster.minreplenishmentlvl','wm_itemmaster.maxreplenishmentqty','view_wm_inventoryrecord.*'])
            ->where('view_wm_inventoryrecord.warehouse_id', $warehouseId)
            ->get();
        return inertia::render(
            "WMS/report/ItemInventory",
            [
                'list' => $list
            ]
        );
    }
    public function MovementPending(Request $request)
    {
        $warehouse_id = $request->user()->warehouse_id;
        if (!$warehouse_id) {
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouse_id = $firstWarehouse ? $firstWarehouse->id : null;
        }
        $list = ViewWmMovementpending::where('warehouse_id', $warehouse_id)
            ->select([
                'warehouse_id',
                'picklist_id',
                'label_id',
                'itemcode',
                'description',
                'moveqty',
                'moveuom',
                'lotnum',
                'expirydate',
                'manufacturingdate',
                'locationfrom_code',
                'locationfrom_type',
                'locationto_code',
                'locationto_type',
                'inventory_id',
                'transactionno',
                'transactiontype',
                'movementcode',
                'referenceno',
                'documentno',
                'transactiondate',
                'quantity',
                'quantityuom',
                'inventory_status',
                'created_at',
                'updated_at',
                'supcusname',
                'drivezone',
                'labelno',
                'labeltotype'
            ])
            ->get();
        return inertia::render(
            "WMS/report/MovementPending",
            [
                'list' => $list
            ]
        );
    }
    public function MovementHistory(Request $request)
    {
        $warehouse_id = $request->user()->warehouse_id;
        if (!$warehouse_id) {
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouse_id = $firstWarehouse ? $firstWarehouse->id : null;
        }
        $list = ViewWmMovementhistory::where('warehouse_id', $warehouse_id)
            ->get();
        return inertia::render(
            "WMS/report/MovementHistory",
            [
                'list' => $list
            ]
        );
    }

public function monthlyInventoryAgeing(Request $request)
{
    $warehouse_id = $request->user()->warehouse_id;
    if (!$warehouse_id) {
        $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
        $warehouse_id = $firstWarehouse ? $firstWarehouse->id : null;
    }

    $year = (int)($request->input('expiry_year') ?: now()->format('Y'));

    $list = DB::table('wm_itemmaster')
        ->leftJoin('view_wm_inventoryrecord', function ($join) use ($warehouse_id, $year) {
            $join->on('wm_itemmaster.id', '=', 'view_wm_inventoryrecord.itemmaster_id')
                ->where('view_wm_inventoryrecord.warehouse_id', '=', $warehouse_id)
                ->where('view_wm_inventoryrecord.expiryyear', '=', $year);
        })
        ->select(
            'wm_itemmaster.itemcode',
            'wm_itemmaster.type',
            'wm_itemmaster.description',
            'wm_itemmaster.handlingunit',
            DB::raw("CAST(SUM(CASE WHEN view_wm_inventoryrecord.expirymonth = '01' THEN view_wm_inventoryrecord.quantity ELSE 0 END) as SIGNED) as Jan"),
            DB::raw("CAST(SUM(CASE WHEN view_wm_inventoryrecord.expirymonth = '02' THEN view_wm_inventoryrecord.quantity ELSE 0 END) as SIGNED) as Feb"),
            DB::raw("CAST(SUM(CASE WHEN view_wm_inventoryrecord.expirymonth = '03' THEN view_wm_inventoryrecord.quantity ELSE 0 END) as SIGNED) as Mar"),
            DB::raw("CAST(SUM(CASE WHEN view_wm_inventoryrecord.expirymonth = '04' THEN view_wm_inventoryrecord.quantity ELSE 0 END) as SIGNED) as Apr"),
            DB::raw("CAST(SUM(CASE WHEN view_wm_inventoryrecord.expirymonth = '05' THEN view_wm_inventoryrecord.quantity ELSE 0 END) as SIGNED) as May"),
            DB::raw("CAST(SUM(CASE WHEN view_wm_inventoryrecord.expirymonth = '06' THEN view_wm_inventoryrecord.quantity ELSE 0 END) as SIGNED) as Jun"),
            DB::raw("CAST(SUM(CASE WHEN view_wm_inventoryrecord.expirymonth = '07' THEN view_wm_inventoryrecord.quantity ELSE 0 END) as SIGNED) as Jul"),
            DB::raw("CAST(SUM(CASE WHEN view_wm_inventoryrecord.expirymonth = '08' THEN view_wm_inventoryrecord.quantity ELSE 0 END) as SIGNED) as Aug"),
            DB::raw("CAST(SUM(CASE WHEN view_wm_inventoryrecord.expirymonth = '09' THEN view_wm_inventoryrecord.quantity ELSE 0 END) as SIGNED) as Sep"),
            DB::raw("CAST(SUM(CASE WHEN view_wm_inventoryrecord.expirymonth = '10' THEN view_wm_inventoryrecord.quantity ELSE 0 END) as SIGNED) as Oct"),
            DB::raw("CAST(SUM(CASE WHEN view_wm_inventoryrecord.expirymonth = '11' THEN view_wm_inventoryrecord.quantity ELSE 0 END) as SIGNED) as Nov"),
            DB::raw("CAST(SUM(CASE WHEN view_wm_inventoryrecord.expirymonth = '12' THEN view_wm_inventoryrecord.quantity ELSE 0 END) as SIGNED) as `Dec`")
        )
        ->where('wm_itemmaster.warehouse_id', '=', $warehouse_id)
        ->groupBy(
            'wm_itemmaster.id',
            'wm_itemmaster.itemcode',
            'wm_itemmaster.type',
            'wm_itemmaster.description',
            'wm_itemmaster.handlingunit'
        )
        ->orderBy('wm_itemmaster.itemcode')
        ->get();

    if ($request->wantsJson()) {
        return response()->json($list);
    }

    return inertia::render(
        "WMS/report/MonthlyInventoryAgeing",
        [
            'list' => $list,
            'selectedWarehouseId' => $warehouse_id,
            'selectedExpiryYear' => $year,
        ]
    );
}
}
