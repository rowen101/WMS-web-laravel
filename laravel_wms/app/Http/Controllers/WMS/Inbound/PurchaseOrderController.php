<?php

namespace App\Http\Controllers\WMS\Inbound;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use App\Models\Wms\WmPodetail;
use App\Models\Wms\WmPoheader;
use App\Models\Wms\WmReceiptdetail;
use App\Models\Wms\WmReceiptheader;
use App\Models\Wms\WmSupplier;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseOrderController extends Controller
{
    /**
     * Display a listing of the purchase orders.
     */
    public function index(Request $request)
    {
        // Get warehouse_id from request (required parameter like API)
        $warehouseId = $request->filled('warehouse_id')
            ? $request->get('warehouse_id')
            : $request->user()->warehouse_id;

        if (!$warehouseId) {
            // For Inertia, we'll get the first active warehouse if not specified
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }

        // If still no warehouse ID, return empty results
        if (!$warehouseId) {
            return Inertia::render('WMS/inbound/po/index', [
                'purchaseOrders' => [],
                'warehouses' => WmWarehouse::where('isactive', 1)
                    ->select('id', 'code', 'description','warehouse_type')
                    ->orderBy('code')
                    ->get(),
                'suppliers' => [],
                'currentWarehouse' => null,
                'filters' => $request->only(['search', 'warehouse_id', 'supplier_id', 'status', 'date_from', 'date_to']),
            ]);
        }

        $query = WmPoheader::with(['warehouse', 'supplier', 'poDetails.itemMaster'])
            ->where('warehouse_id', $warehouseId)
            ->orderBy('podate', 'desc');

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
            $query->whereDate('podate', '>=', $request->get('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('podate', '<=', $request->get('date_to'));
        }


        $warehouses = WmWarehouse::where('isactive', 1)
            ->select('id', 'code', 'description','warehouse_type')
            ->orderBy('code')
            ->get();

        $suppliers = WmSupplier::where('isactive', 1)
            ->select('id', 'supcode', 'supname')
            ->orderBy('supcode')
            ->get();

        $purchaseOrders = $query->get();

       return Inertia::render('WMS/inbound/po/index', [

        'purchaseOrders' => $purchaseOrders,
        'warehouses' => $warehouses,
        'suppliers' => $suppliers,
        'currentWarehouse' => $warehouseId,
        'filters' => $request->only(['search', 'warehouse_id', 'supplier_id', 'status', 'date_from', 'date_to']),
    ]);
    }



    /**
     * Store a newly created purchase order in storage.
     */
    public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'warehouse_id' => 'required|integer|exists:wm_warehouse,id',
        'supplier_id' => 'required|integer|exists:wm_supplier,id',
        'pono' => 'nullable|string|max:20|unique:wm_poheader,pono',
        'podate' => 'required|date',
        'referenceno' => 'nullable|string|max:50',
        'documentno' => 'nullable|string|max:50',
        'deliveryno' => 'nullable|string|max:50',
        'trucker' => 'nullable|string|max:100',
        'plateno' => 'nullable|string|max:20',
        'cvno' => 'nullable|string|max:20',
        'driver' => 'nullable|string|max:100',
        'expecteddate' => 'nullable|date',
        'remarks' => 'nullable|string',
        'recordsource' => 'nullable|string|max:50',
        'tracecode' => 'nullable|string|max:50',
        'status' => 'nullable|string|size:1', // Changed to size:1 like receipt controller
        'createdby' => 'required|string|max:100',
        'Details' => 'required|array|min:1',
        'Details.*.itemmaster_id' => 'required|integer|exists:wm_itemmaster,id',
        'Details.*.description' => 'nullable|string',
        'Details.*.qtypo' => 'required|numeric|min:0',
        'Details.*.qtyuom' => 'required|string|max:20', // Changed to required like receipt controller
        'Details.*.total_unitweight' => 'nullable|numeric|min:0' // Added validation
    ]);

    if ($validator->fails()) {
        return redirect()->back()
            ->with('error', 'Validation failed')
            ->withErrors($validator->errors()) // Changed to match receipt controller pattern
            ->withInput();
    }

    DB::beginTransaction();

    try {
        // Get supplier name (following receipt controller pattern)
        $supplier = WmSupplier::find($request->supplier_id);

        // Create PO header (following receipt controller pattern)
        $poHeader = WmPoheader::create([
            'warehouse_id' => $request->warehouse_id,
            'supplier_id' => $request->supplier_id,
            'pono' => $request->pono,
            'podate' => $request->podate,
            'referenceno' => $request->referenceno,
            'documentno' => $request->documentno,
            'supname' => $supplier->supname ?? '', // Following receipt controller pattern
            'deliveryno' => $request->deliveryno,
            'trucker' => $request->trucker,
            'plateno' => $request->plateno,
            'cvno' => $request->cvno,
            'driver' => $request->driver,
            'expecteddate' => $request->expecteddate,
            'remarks' => $request->remarks,
            'recordsource' => $request->recordsource ?? 'WEB', // Default value like receipt controller
            'tracecode' => $request->tracecode,
            'status' => $request->status ?? 'O', // Default status 'O' for Open
            'createdby' => $request->createdby,
            'created_at' => now()
        ]);

        $details = $request->input('Details', $request->input('details', []));
        if (is_string($details)) {
            $decoded = json_decode($details, true);
            $details = is_array($decoded) ? $decoded : [];
        }

        if (is_array($details) && count($details) > 0) {
            foreach ($details as $detailData) {
                $poHeader->poDetails()->create([
                    'itemmaster_id' => $detailData['itemmaster_id'],
                    'description' => $detailData['description'] ?? '',
                    'qtypo' => $detailData['qtypo'] ?? 0,
                    'qtyuom' => $detailData['qtyuom'] ?? 'EA',
                    'total_unitweight' => $detailData['total_unitweight'] ?? 0,
                ]);
            }
        }

        DB::commit();

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'create',
            'auditable_type' => WmPoheader::class,
            'auditable_id' => $poHeader->id,
            'old_values' => null,
            'new_values' => $poHeader->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('wms.purchase-orders.index')
            ->with('success', 'Purchase Order created successfully!'); // Added exclamation to match receipt controller

    } catch (\Exception $e) {
        DB::rollback();
        return redirect()->back()
            ->with('error', 'Failed to create Purchase Order: ' . $e->getMessage())
            ->withInput();
    }
}



    /**
     * Update the specified purchase order in storage.
     */
    public function update(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'required|exists:wm_warehouse,id',
            'supplier_id' => 'required|exists:wm_supplier,id',
            'pono' => 'nullable|string|max:20|unique:wm_poheader,pono,' . $id,
            'podate' => 'required|date',
            'potype' => 'nullable|string|max:20',
            'referenceno' => 'nullable|string|max:50',
            'documentno' => 'nullable|string|max:50',
            'supname' => 'nullable|string|max:100',
            'deliveryno' => 'nullable|string|max:50',
            'trucker' => 'nullable|string|max:100',
            'plateno' => 'nullable|string|max:20',
            'cvno' => 'nullable|string|max:20',
            'driver' => 'nullable|string|max:100',
            'expecteddate' => 'nullable|date',
            'remarks' => 'nullable|string',
            'total_receivedweight' => 'nullable|numeric|min:0',
            'recordsource' => 'nullable|string|max:50',
            'tracecode' => 'nullable|string|max:50',
            'status' => 'nullable|string|size:1',
            'modifiedby' => 'required|string|max:100',
            'Details' => 'required|array|min:1',
            'Details.*.itemmaster_id' => 'required|exists:wm_itemmaster,id',
            'Details.*.description' => 'nullable|string|max:255',
            'Details.*.qtypo' => 'required|numeric|min:0',
            'Details.*.qtyuom' => 'required|string|max:20',
            'Details.*.total_unitweight' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->with('error', 'Validation failed')
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();

        try {
            $poHeader = WmPoheader::find($id);

            if (!$poHeader) {
                return response()->json([
                    'success' => false,
                    'message' => 'Purchase Order not found'
                ], 404);
            }

            // Get supplier name
            $supplier = WmSupplier::find($request->supplier_id);

            $updateData = $request->except('Details');
            $updateData['supname'] = $supplier->supname ?? $request->supname ?? '';
            $updateData['updatedate'] = now();

            if ($request->has('modifiedby')) {
                $updateData['updatedby'] = $request->modifiedby;
                unset($updateData['modifiedby']);
            }

            $poHeader->update($updateData);

            $existingDetails = WmPodetail::where('poheader_id', $id)->get();
            $existingById = $existingDetails->keyBy('id');

            $hasQtyOrdered = Schema::hasColumn('wm_podetail', 'qtyordered');
            $hasQtyPo = Schema::hasColumn('wm_podetail', 'qtypo');
            $hasQtyReceived = Schema::hasColumn('wm_podetail', 'qtyreceived');

            $incomingIds = [];

            if (!empty($request->Details)) {
                foreach ($request->Details as $detail) {
                    $detailId = $detail['id'] ?? null;
                    $qty = $detail['qtypo'] ?? ($detail['qtyordered'] ?? ($detail['qtyreceived'] ?? 0));
                    $totalUnitWeight = $detail['total_unitweight'] ?? ($detail['totalweight'] ?? 0);

                    $detailRow = [
                        'poheader_id' => $poHeader->id,
                        'itemmaster_id' => $detail['itemmaster_id'],
                        'description' => $detail['description'] ?? '',
                        'qtyuom' => $detail['qtyuom'] ?? 'EA',
                        'total_unitweight' => $totalUnitWeight,
                    ];

                    if ($hasQtyOrdered) $detailRow['qtyordered'] = $qty;
                    if ($hasQtyPo) $detailRow['qtypo'] = $qty;
                    if ($hasQtyReceived) $detailRow['qtyreceived'] = $detail['qtyreceived'] ?? 0;

                    if ($detailId && $existingById->has((int) $detailId)) {
                        $poDetail = $existingById->get((int) $detailId);
                        $poDetail->update($detailRow);
                        $incomingIds[] = (string) $poDetail->id;
                    } else {
                        unset($detailRow['poheader_id']);
                        $created = $poHeader->poDetails()->create($detailRow);
                        $incomingIds[] = (string) $created->id;
                    }
                }
            }

            $incomingSet = array_flip($incomingIds);
            foreach ($existingDetails as $existing) {
                if (isset($incomingSet[(string) $existing->id])) continue;

                $hasReceipts = WmReceiptdetail::where('podetail_id', $existing->id)->exists();
                if ($hasReceipts) {
                    continue;
                }

                $existing->delete();
            }

            DB::commit();

            Audit::create([
                'user_type' => get_class(Auth::user()),
                'user_id' => Auth::id(),
                'event' => 'update',
                'auditable_type' => WmPoheader::class,
                'auditable_id' => $poHeader->id,
                'old_values' => $poHeader->getOriginal(),
                'new_values' => $poHeader->fresh()->toArray(),
                'url' => request()->fullUrl(),
                'user_agent' => request()->userAgent(),
                'ip_address' => request()->ip(),
            ]);

            return redirect()->route('wms.purchase-orders.index')
                ->with('success', 'Purchase Order updated successfully.');

        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()
                ->with('error', 'Failed to update Purchase Order: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified purchase order from storage.
     */
    public function destroy(WmPoheader $purchaseOrder): RedirectResponse
    {
        // Check if PO has related receipts
        if ($purchaseOrder->receiptHeaders()->exists()) {
            return redirect()->back()
                ->with('error', 'Cannot delete purchase order with existing receipts.');
        }

        DB::transaction(function () use ($purchaseOrder) {
            $purchaseOrder->details()->delete();
            $purchaseOrder->delete();
        });

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'delete',
            'auditable_type' => WmPoheader::class,
            'auditable_id' => $purchaseOrder->id,
            'old_values' => $purchaseOrder->toArray(),
            'new_values' => null,
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('wms.purchase-orders.index')
            ->with('success', 'Purchase Order deleted successfully.');
    }

}
