<?php

namespace App\Http\Controllers\WMS\Inbound;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Wms\WmReceiptheader;
use App\Models\Wms\WmReceiptdetail;
use App\Models\Wms\WmWarehouse;
use App\Models\Wms\WmSupplier;
use App\Models\Wms\WmPoheader;
use App\Models\Wms\WmPodetail;
use App\Models\Wms\WmItemmaster;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class InvInController extends Controller
{
     public function index(Request $request)
    {
        // Get warehouse_id from request (required parameter like API)
      $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            // For Inertia, we'll get the first active warehouse if not specified
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }

        // If still no warehouse ID, return empty results
        if (!$warehouseId) {
            return Inertia::render('WMS/inbound/Inventory-in/index', [
                'receipts' => [],
                'warehouses' => WmWarehouse::where('isactive', 1)
                    ->select('id', 'code', 'description','warehouse_type')
                    ->orderBy('code')
                    ->get(),
                'suppliers' => [],
                'purchaseOrders' => [],
                'currentWarehouse' => null,
                'filters' => $request->only(['search', 'warehouse_id', 'supplier_id', 'status', 'date_from', 'date_to']),
            ]);
        }

        $query = WmReceiptheader::with(['warehouse', 'supplier', 'receiptDetails.itemMaster'])
            ->where('warehouse_id', $warehouseId)
            ->where('receipttype', 'R00')
            ->orderBy('receiptdate', 'desc');



        // Apply supplier filter
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->get('supplier_id'));
        }

        // Apply status filter
        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        // Apply date range filter
        if ($request->filled('date_from')) {
            $query->whereDate('receiptdate', '>=', $request->get('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('receiptdate', '<=', $request->get('date_to'));
        }

        // Transform data to match API structure
        $receipts = $query->get()->map(function ($receipt) {
            return [
                'id' => $receipt->id,
                'receiptno' => $receipt->receiptno,
                'warehouse_id' => $receipt->warehouse_id,
                'poheader_id' => $receipt->poheader_id,
                'receiptdate' => $receipt->receiptdate,
                'receipttype' => $receipt->receipttype,
                'referenceno' => $receipt->referenceno,
                'documentno' => $receipt->documentno,
                'documentdate' => $receipt->documentdate,
                'supplier_id' => $receipt->supplier_id,
                'supname' => $receipt->supname,
                'deliveryno' => $receipt->deliveryno,
                'trucker' => $receipt->trucker,
                'plateno' => $receipt->plateno,
                'cvno' => $receipt->cvno,
                'driver' => $receipt->driver,
                'arrivaldate' => $receipt->arrivaldate,
                'unloadingstart' => $receipt->unloadingstart,
                'unloadingfinish' => $receipt->unloadingfinish,
                'remarks' => $receipt->remarks,
                'recordsource' => $receipt->recordsource,
                'status' => $receipt->status,
                'createdby' => $receipt->createdby,
                'created_at' => $receipt->created_at,
                'updated_at' => $receipt->updated_at,
                'Details' => $receipt->receiptDetails->map(function ($detail) {
                    return [
                        'id' => $detail->id,
                        'receiptheader_id' => $detail->receiptheader_id,
                        'podetail_id' => $detail->podetail_id,
                        'itemmaster_id' => $detail->itemmaster_id,
                        'itemcode' => $detail->itemMaster->itemcode ?? '',
                        'description' => $detail->itemMaster->description ?? $detail->description,
                        'qtyreceived' => $detail->qtyreceived,
                        'qtyuom' => $detail->qtyuom,
                        'qtyconfirmed' => $detail->qtyconfirmed,
                        'total_unitweight' => $detail->total_unitweight
                    ];
                })->toArray()
            ];
        });

        $warehouses = WmWarehouse::where('isactive', 1)
            ->select('id', 'code', 'description','warehouse_type')
            ->orderBy('code')
            ->get();

        $suppliers = WmSupplier::where('isactive', 1)
            ->select('id', 'supcode', 'supname')
            ->orderBy('supcode')
            ->get();



       return Inertia::render('WMS/inbound/inventory-in/index', [
        'receipts' => $receipts,
        'warehouses' => $warehouses,
        'suppliers' => $suppliers,
        'currentWarehouse' => $warehouseId,
        'filters' => $request->only(['search', 'warehouse_id', 'supplier_id', 'status', 'date_from', 'date_to']),
    ]);
    }


}
