<?php

namespace App\Http\Controllers\WMS\Inbound;

use App\Http\Controllers\Controller;
use App\Models\Wms\Views\ViewWmInventoryrecord;
use App\Models\Wms\WmMovement;
use App\Models\Wms\WmReceiptheader;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class LabelingPicklistController extends Controller
{
    public function index(Request $request): Response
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

        return Inertia::render('WMS/inbound/labeling-picklist/index', [
            'list' => $list
        ]);
    }

    public function print(Request $request): Response
    {
        $ids = explode(',', $request->query('id', ''));

        $items = ViewWmInventoryrecord::whereIn('inventory_id', $ids)
            ->get()
            ->map(function ($item) {
                return [
                    'receiptno' => $item->receiptno,
                    'warehouseCode' => $item->warehouse_id, // Or join with warehouse table if needed
                    'labelno' => $item->labelno,
                    'lotnum' => $item->lotnum,
                    'quantity' => $item->quantity,
                    'quantityuom' => $item->quantityuom,
                    'itemCode' => $item->itemcode,
                    'description' => $item->description,
                    'supname' => $item->supname,
                    'cvno' => $item->cvno,
                    'createdby' => $item->createdby,
                    'expirydate' => $item->expirydate ? $item->expirydate->format('Y-m-d') : '',
                    'manufacturingdate' => $item->manufacturingdate ? $item->manufacturingdate->format('Y-m-d') : '',
                    'createdate' => $item->created_at ? $item->created_at->format('Y-m-d') : '',
                    'remarks' => $item->labelremarks,
                ];
            });

        return Inertia::render('WMS/inbound/labeling-picklist/Print', [
            'items' => $items
        ]);
    }
}
