<?php

namespace App\Http\Controllers\WMS\outbound;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Models\Wms\WmCustomer;
use App\Models\Wms\WmWarehouse;
use App\Models\Wms\WmItemmaster;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Wms\WmIssuanceDetail;
use App\Models\Wms\WmIssuanceHeader;
use Illuminate\Support\Facades\Validator;

class InvOutController extends Controller
{
     public function index(Request $request)
    {
        // Get warehouse_id from request (required parameter like API)
        $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }

        if (!$warehouseId) {
            return Inertia::render('WMS/outbound/inventory-out/index', [
                'receipts' => [],
                'warehouses' => WmWarehouse::where('isactive', 1)
                    ->select('id', 'code', 'description')
                    ->orderBy('code')
                    ->get(),
                'customers' => [],
                'currentWarehouse' => null,
                'filters' => $request->only(['search', 'warehouse_id', 'status', 'date_from', 'date_to']),
            ]);
        }

        $query = WmIssuanceHeader::with(['warehouse', 'customer', 'viewIssuanceDetails'])
            ->where('warehouse_id', $warehouseId)
            ->where('issuancetype', 'I00')
            ->orderBy('id', 'desc');

        // Apply filters
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->get('customer_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('transdate', '>=', $request->get('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('transdate', '<=', $request->get('date_to'));
        }

        $issuances = $query->get()->map(function ($issuance) {
            return [
                'id' => $issuance->id,
                'issuanceno' => $issuance->issuanceno,
                'warehouse_id' => $issuance->warehouse_id,
                'customer_id' => $issuance->customer_id,
                'issuancetype' => $issuance->issuancetype,
                'referenceno' => $issuance->referenceno,
                'documentno' => $issuance->documentno,
                'transdate' => $issuance->transdate,
                'duedate' => $issuance->duedate,
                'cusname' => $issuance->cusname,
                'remarks' => $issuance->remarks,
                'status' => $issuance->status,
                'tracecode' => $issuance->tracecode,
                'recordsource' => $issuance->recordsource,
                'createdby' => $issuance->createdby,
                'UpdatedBy' => $issuance->updatedby,
                'createdate' => $issuance->created_at,
                'updated_at' => $issuance->updated_at,
                'Details' => $issuance->viewIssuanceDetails->map(function ($detail) {
                    return [
                        'id' => $detail->id,
                        'issuanceheader_id' => $detail->issuanceheader_id,
                        'linnum' => $detail->linnum,
                        'itemmaster_id' => $detail->itemmaster_id,
                        'itemcode' => $detail->ItemCode ?? '',
                        'description' => $detail->description ?? '',
                        'qtyordered' => $detail->qtyordered,
                        'qtyserved' => $detail->qtyserved,
                        'qtyuom' => $detail->qtyuom,
                        'lotnumrequired' => $detail->lotnumrequired,
                        'qtyallocated' => $detail->qtyallocated,
                        'qtypicked' => $detail->qtypicked,
                    ];
                })->toArray(),
            ];
        });

        return Inertia::render('WMS/outbound/inventory-out/index', [
            'receipts' => $issuances,
            'warehouses' => WmWarehouse::where('isactive', 1)
                ->select('id', 'code', 'description')
                ->orderBy('code')
                ->get(),
            'customers' => WmCustomer::where('status', 'A')
                ->orderBy('cusname')
                ->get(['id', 'cuscode', 'cusname', 'leadtime']),
            'currentWarehouse' => $warehouseId,
            'filters' => $request->only(['search', 'warehouse_id', 'status', 'date_from', 'date_to']),
        ]);
    }


}
