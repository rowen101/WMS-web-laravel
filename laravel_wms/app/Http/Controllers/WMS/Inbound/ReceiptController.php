<?php

namespace App\Http\Controllers\WMS\Inbound;

use App\Http\Controllers\Controller;
use App\Http\Requests\WMS\Inbound\ReceiptRequest;
use App\Models\Core\Audit;
use App\Models\Wms\WmInventory;
use App\Models\Wms\WmItemmaster;
use App\Models\Wms\WmPodetail;
use App\Models\Wms\WmPoheader;
use App\Models\Wms\WmReceiptdetail;
use App\Models\Wms\WmReceiptheader;
use App\Models\Wms\WmSupplier;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class ReceiptController extends Controller
{
    /**
     * Display a listing of the receipts.
     */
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
            return Inertia::render('WMS/inbound/received-shipment/index', [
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
            ->where('receipttype', 'R01')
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
                        'handlingunit' => $detail->handlingunit ?? $detail->handlingunit,
                        'qtyreceived' => $detail->qtyreceived ?? $detail->qtyreceived,
                        'qtyuom' => $detail->qtyuom,
                        'qtyconfirmed' => $detail->qtyconfirmed,
                        'unitweight' => $detail->itemMaster->unitweight,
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

        $purchaseOrders = WmPoheader::with(['poDetails.itemMaster'])
            ->where('warehouse_id', $warehouseId)
            ->where('status', 'O')
            ->get()
            ->map(function ($po) {
                return [
                    'id' => $po->id,
                    'pono' => $po->pono,
                    'supplier_id' => $po->supplier_id,
                    'referenceno' => $po->referenceno,
                    'documentno' => $po->documentno,
                    'remarks' => $po->remarks,
                    'deliveryno' => $po->deliveryno,
                    'trucker' => $po->trucker,
                    'plateno' => $po->plateno,
                    'cvno' => $po->cvno,
                    'driver' => $po->driver,
                    'poDetails' => $po->poDetails->map(function ($detail) {
                        return [
                            'id' => $detail->id,
                            'itemmaster_id' => $detail->itemmaster_id,
                            'qtypo' => $detail->qtypo,
                            'qtyuom' => $detail->qtyuom,
                            'handlingunit' => $detail->handlingunit,
                            'description' => $detail->description,
                            'total_unitweight' => $detail->total_unitweight,
                            'itemMaster' => $detail->itemMaster ? [
                                'itemcode' => $detail->itemMaster->itemcode,
                                'description' => $detail->itemMaster->description,
                                'handlingunit' => $detail->itemMaster->handlingunit,
                                'eachuom' => $detail->itemMaster->eachuom,
                                'unitweight' => $detail->itemMaster->unitweight,
                            ] : null,
                        ];
                    }),
                ];
            });

        return Inertia::render('WMS/inbound/received-shipment/index', [
            'receipts' => $receipts,
            'warehouses' => $warehouses,
            'suppliers' => $suppliers,
            'purchaseOrders' => $purchaseOrders,
            'currentWarehouse' => $warehouseId,
            'filters' => $request->only(['search', 'warehouse_id', 'supplier_id', 'status', 'date_from', 'date_to']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            $firstWarehouse = WmWarehouse::where('isactive', true)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }

        $warehouses = WmWarehouse::where('isactive', true)->get();
        $suppliers = WmSupplier::where('warehouse_id', $warehouseId)
            ->where('isactive', true)
            ->get();

        $purchaseOrders = WmPoheader::with(['poDetails.itemMaster'])
            ->where('warehouse_id', $warehouseId)
            ->where('status', 'O')
            ->get();

        return Inertia::render('WMS/inbound/received-shipment/Manage', [
            'warehouses' => $warehouses,
            'suppliers' => $suppliers,
            'purchaseOrders' => $purchaseOrders,
            'currentWarehouse' => $warehouseId,
            'receipt' => null
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ReceiptRequest $request)
    {
        DB::beginTransaction();

        try {
            // Get supplier name
            $supplier = WmSupplier::find($request->supplier_id);

            // Create receipt header
            $receiptHeader = WmReceiptheader::create([
                'warehouse_id' => $request->warehouse_id,
                'poheader_id' => $request->poheader_id ?? 0,
                'supplier_id' => $request->supplier_id,
                'receiptdate' => $request->receiptdate,
                'receipttype' => $request->receipttype,
                'referenceno' => $request->referenceno,
                'documentno' => $request->documentno,
                'documentdate' => $request->documentdate,
                'supname' => $supplier->supname ?? '',
                'deliveryno' => $request->deliveryno,
                'trucker' => $request->trucker,
                'plateno' => $request->plateno,
                'cvno' => $request->cvno,
                'driver' => $request->driver,
                'arrivaldate' => $request->arrivaldate,
                'unloadingstart' => $request->unloadingstart,
                'unloadingfinish' => $request->unloadingfinish,
                'remarks' => $request->remarks,
                'recordsource' => $request->recordsource ?? 'WEB',
                'status' => $request->status,
                'createdby' => $request->createdby,
                'created_at' => now()
            ]);

            // Create receipt details
            if (!empty($request->Details)) {
                foreach ($request->Details as $detailData) {
                    $receiptDetail = WmReceiptdetail::create([
                        'receiptheader_id' => $receiptHeader->id,
                        'podetail_id' => $detailData['podetail_id'] ?? 0,
                        'itemmaster_id' => $detailData['itemmaster_id'],
                        'description' => $detailData['description'] ?? '',
                        'qtyreceived' => $detailData['qtyreceived'],
                        'qtyuom' => $detailData['qtyuom'],
                        'qtyconfirmed' => $detailData['qtyconfirmed'],
                        'total_unitweight' => $detailData['total_unitweight'] ?? 0,
                        'created_at' => now()
                    ]);

                    // Update PO detail quantities if podetail_id exists
                    if (!empty($detailData['podetail_id']) && $detailData['podetail_id'] > 0) {
                        $poDetail = WmPodetail::find($detailData['podetail_id']);
                        if ($poDetail) {
                            $poDetail->qtyreceived += $detailData['qtyreceived'];
                            $poDetail->save();
                        }
                    }
                }
            }

            // Update PO header status to 'C' if poheader_id is provided
            if (!empty($request->poheader_id) && $request->poheader_id > 0) {
                $poHeader = WmPoheader::find($request->poheader_id);
                if ($poHeader) {
                    $poHeader->status = 'C';
                    $poHeader->save();
                }
            }

            DB::commit();

            Audit::create([
                'user_type' => get_class(Auth::user()),
                'user_id' => Auth::id(),
                'event' => 'create',
                'auditable_type' => WmReceiptheader::class,
                'auditable_id' => $receiptHeader->id,
                'old_values' => null,
                'new_values' => $receiptHeader->toArray(),
                'url' => request()->fullUrl(),
                'user_agent' => request()->userAgent(),
                'ip_address' => $request->ip(),
            ]);

            return redirect()->route('wms.inbound.receipts.index')
                ->with('success', 'Receipt created successfully!');

        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()
                ->with('error', 'Failed to create receipt: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id, Request $request)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ReceiptRequest $request, string $id)
    {
        DB::beginTransaction();

        try {
            $receiptHeader = WmReceiptheader::find($id);

            if (!$receiptHeader) {
                return redirect()->back()
                    ->with('error', 'Receipt not found')
                    ->withInput();
            }

            $existingDetails = WmReceiptdetail::where('receiptheader_id', $id)->get();
            $existingById = $existingDetails->keyBy('id');

            foreach ($existingDetails as $detail) {
                if ($detail->podetail_id) {
                    $poDetail = WmPodetail::find($detail->podetail_id);
                    if ($poDetail) {
                        $poDetail->qtyreceived -= $detail->qtyreceived;
                        $poDetail->save();
                    }
                }
            }

            $supplier = WmSupplier::find($request->supplier_id);

            $receiptHeader->update([
                'warehouse_id' => $request->warehouse_id,
                'poheader_id' => $request->poheader_id ?? 0,
                'supplier_id' => $request->supplier_id,
                'receiptdate' => $request->receiptdate,
                'receipttype' => $request->receipttype,
                'referenceno' => $request->referenceno,
                'documentno' => $request->documentno,
                'documentdate' => $request->documentdate,
                'supname' => $supplier->supname ?? '',
                'deliveryno' => $request->deliveryno,
                'trucker' => $request->trucker,
                'plateno' => $request->plateno,
                'cvno' => $request->cvno,
                'driver' => $request->driver,
                'arrivaldate' => $request->arrivaldate,
                'unloadingstart' => $request->unloadingstart,
                'unloadingfinish' => $request->unloadingfinish,
                'remarks' => $request->remarks,
                'status' => $request->status,
                'updatedby' => $request->modifiedby
            ]);

            $incomingIds = [];

            if (!empty($request->Details)) {
                foreach ($request->Details as $detailData) {
                    $detailId = $detailData['id'] ?? null;
                    if ($detailId && $existingById->has($detailId)) {
                        $receiptDetail = $existingById->get($detailId);
                        $receiptDetail->update([
                            'podetail_id' => $detailData['podetail_id'] ?? 0,
                            'itemmaster_id' => $detailData['itemmaster_id'],
                            'description' => $detailData['description'] ?? '',
                            'qtyreceived' => $detailData['qtyreceived'],
                            'qtyuom' => $detailData['qtyuom'],
                            'qtyconfirmed' => $detailData['qtyconfirmed'],
                            'total_unitweight' => $detailData['total_unitweight'] ?? 0
                        ]);
                        $incomingIds[] = (string) $receiptDetail->id;
                    } else {
                        $receiptDetail = WmReceiptdetail::create([
                            'receiptheader_id' => $receiptHeader->id,
                            'podetail_id' => $detailData['podetail_id'] ?? 0,
                            'itemmaster_id' => $detailData['itemmaster_id'],
                            'description' => $detailData['description'] ?? '',
                            'qtyreceived' => $detailData['qtyreceived'],
                            'qtyuom' => $detailData['qtyuom'],
                            'qtyconfirmed' => $detailData['qtyconfirmed'],
                            'total_unitweight' => $detailData['total_unitweight'] ?? 0
                        ]);
                        $incomingIds[] = (string) $receiptDetail->id;
                    }

                    if (!empty($detailData['podetail_id']) && (int) $detailData['podetail_id'] > 0) {
                        $poDetail = WmPodetail::find((int) $detailData['podetail_id']);
                        if ($poDetail) {
                            $poDetail->qtyreceived += $detailData['qtyreceived'];
                            $poDetail->save();
                        }
                    }
                }
            }

            $incomingSet = array_flip($incomingIds);
            foreach ($existingDetails as $existing) {
                if (isset($incomingSet[(string) $existing->id])) continue;

                $hasInventory = WmInventory::where('receiptdetail_id', $existing->id)->exists();
                if ($hasInventory) {
                    $existing->update([
                        'qtyreceived' => 0,
                        'qtyconfirmed' => 0,
                        'total_unitweight' => 0
                    ]);
                } else {
                    $existing->delete();
                }
            }

            DB::commit();

            Audit::create([
                'user_type' => get_class(Auth::user()),
                'user_id' => Auth::id(),
                'event' => 'update',
                'auditable_type' => WmReceiptheader::class,
                'auditable_id' => $receiptHeader->id,
                'old_values' => $receiptHeader->getOriginal(),
                'new_values' => $receiptHeader->fresh()->toArray(),
                'url' => request()->fullUrl(),
                'user_agent' => request()->userAgent(),
                'ip_address' => request()->ip(),
            ]);

            return redirect()->route('wms.inbound.receipts.index')
                ->with('success', 'Receipt updated successfully!');

        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()
                ->with('error', 'Failed to update receipt: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        DB::beginTransaction();

        try {
            $receiptHeader = WmReceiptheader::find($id);

            if (!$receiptHeader) {
                return response()->json([
                    'success' => false,
                    'message' => 'Receipt not found'
                ], 404);
            }

            // Reverse PO detail quantities
            $receiptDetails = WmReceiptdetail::where('receiptheader_id', $id)->get();
            foreach ($receiptDetails as $detail) {
                if ($detail->podetail_id) {
                    $poDetail = WmPodetail::find($detail->podetail_id);
                    if ($poDetail) {
                        $poDetail->qtyreceived -= $detail->qtyreceived;
                        $poDetail->save();
                    }
                }
            }

            // Delete receipt details
            WmReceiptdetail::where('receiptheader_id', $id)->delete();

            // Delete receipt header
            $receiptHeader->delete();

            DB::commit();

            Audit::create([
                'user_type' => get_class(Auth::user()),
                'user_id' => Auth::id(),
                'event' => 'delete',
                'auditable_type' => WmReceiptheader::class,
                'auditable_id' => $receiptHeader->id,
                'old_values' => $receiptHeader->toArray(),
                'new_values' => null,
                'url' => request()->fullUrl(),
                'user_agent' => request()->userAgent(),
                'ip_address' => request()->ip(),
            ]);

            return redirect()->back()
                ->with('success', 'Receipt deleted successfully');

        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()
                ->with('error', 'Failed to delete receipt: ' . $e->getMessage());
        }
    }

    /**
     * Get PO details for a specific purchase order
     */
    public function getPODetails(Request $request, $po_id)
    {
        try {
            if (!$po_id) {
                return redirect()->back()
                    ->with('error', 'Purchase Order ID is required');
            }

            $poDetails = WmPodetail::with(['itemMaster'])
                ->where('poheader_id', $po_id)
                ->get();

            if ($poDetails->isEmpty()) {
                return redirect()->back()
                    ->with('error', 'No details found for this Purchase Order');
            }

            $formattedDetails = $poDetails->map(function ($detail) {
                return [
                    'id' => $detail->id,
                    'poheader_id' => $detail->poheader_id,
                    'itemmaster_id' => $detail->itemmaster_id,
                    'itemcode' => $detail->itemMaster->itemcode ?? '',
                    'description' => $detail->itemMaster->description ?? $detail->description,
                    'ordered_qty' => $detail->qtyordered ?? 0,
                    'received_qty' => $detail->qtyreceived ?? 0,
                    'unit_price' => $detail->unitprice ?? 0,
                    'total_unitweight' => $detail->total_unitweight ?? 0,
                    'uom' => $detail->qtyuom ?? '',
                ];
            });

            return redirect()->back()
                ->with('success', 'PO details retrieved successfully')
                ->with('data', [
                    'details' => $formattedDetails
                ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve PO details',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get bulk items by item codes and warehouse
     */
    public function getBulkItems(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'required|integer|exists:wm_warehouse,id',
            'itemCodes' => 'required|array',
            'itemCodes.*' => 'string'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->with('error', 'Validation failed.');
        }

        try {
            $itemCodes = $request->itemCodes;
            $warehouseId = $request->warehouse_id;

            $items = WmItemmaster::whereIn('itemcode', $itemCodes)
                ->where('warehouse_id', $warehouseId)
                ->get();

            $foundCodes = $items->pluck('itemcode')->toArray();
            $notFoundCodes = array_diff($itemCodes, $foundCodes);

            $formattedItems = $items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'itemcode' => $item->itemcode,
                    'description' => $item->description,
                    'eachuom' => $item->eachuom ?? '',
                    'warehouse_id' => $item->warehouse_id,
                    'unitweight' => $item->total_unitweight
                ];
            });

            return redirect()->back()
                ->with('success', 'Items retrieved successfully.')
                ->with('data', [
                    'items' => $formattedItems,
                    'notFoundCodes' => array_values($notFoundCodes)
                ]);

        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * API: Get all receive headers with details filtered by warehouse_id (delegates to index)
     */
    public function apiGetAll(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            return response()->json([
                'success' => false,
                'message' => 'warehouse_id is required'
            ], 400);
        }

        $query = WmReceiptheader::with(['receiptDetails.itemMaster'])
            ->where('warehouse_id', $warehouseId)
            ->orderBy('receiptdate', 'desc');

        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('receiptno', 'like', "%{$search}%")
                    ->orWhere('referenceno', 'like', "%{$search}%")
                    ->orWhere('documentno', 'like', "%{$search}%")
                    ->orWhere('supname', 'like', "%{$search}%");
            });
        }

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
                        'handlingunit' => $detail->handlingunit ?? $detail->handlingunit,
                        'qtyconfirmed' => $detail->qtyconfirmed,
                        'total_unitweight' => $detail->total_unitweight
                    ];
                })->toArray()
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $receipts
        ]);
    }

    /**
     * API: Get single receive header with details by id (optional warehouse_id filter)
     */
    public function apiGetOne(int $id, Request $request)
    {
        $warehouseId = $request->query('warehouse_id');

        $query = WmReceiptheader::with(['receiptDetails.itemMaster'])
            ->where('id', $id);

        if ($warehouseId) {
            $query->where('warehouse_id', (int) $warehouseId);
        }

        $rr = $query->first();
        if (!$rr) {
            return response()->json(['message' => 'Not Found'], 404);
        }

        $payload = [
            'id' => $rr->id,
            'receiptno' => $rr->receiptno,
            'warehouse_id' => $rr->warehouse_id,
            'poheader_id' => $rr->poheader_id,
            'receiptdate' => $rr->receiptdate,
            'receipttype' => $rr->receipttype,
            'referenceno' => $rr->referenceno,
            'documentno' => $rr->documentno,
            'documentdate' => $rr->documentdate,
            'supplier_id' => $rr->supplier_id,
            'supname' => $rr->supname,
            'deliveryno' => $rr->deliveryno,
            'trucker' => $rr->trucker,
            'plateno' => $rr->plateno,
            'cvno' => $rr->cvno,
            'driver' => $rr->driver,
            'arrivaldate' => $rr->arrivaldate,
            'unloadingstart' => $rr->unloadingstart,
            'unloadingfinish' => $rr->unloadingfinish,
            'remarks' => $rr->remarks,
            'recordsource' => $rr->recordsource,
            'status' => $rr->status,
            'createdby' => $rr->createdby,
            'Details' => $rr->receiptDetails->map(function (WmReceiptdetail $d) {
                $item = $d->itemMaster;
                return [
                    'id' => $d->id,
                    'receiptheader_id' => $d->receiptheader_id,
                    'podetail_id' => $d->podetail_id,
                    'itemmaster_id' => $d->itemmaster_id,
                    'itemcode' => $item->itemcode ?? '',
                    'description' => $item->description ?? '',
                    'qtyreceived' => $d->qtyreceived,
                    'qtyuom' => $d->qtyuom,
                    'qtyconfirmed' => $d->qtyconfirmed,
                ];
            })->toArray(),
        ];

        return response()->json($payload);
    }

    /**
     * Search item master
     */
    public function searchItemMaster(Request $request): JsonResponse
    {
        $warehouseId = $request->integer('warehouse_id') ?: ($request->user()->warehouse_id ?? null);
        if (!$warehouseId) {
            return response()->json([
                'success' => false,
                'message' => 'warehouse_id is required',
            ], 400);
        }

        $term = trim((string) $request->input('q', ''));
        if ($term === '') {
            return response()->json([
                'success' => true,
                'warehouse_id' => (int) $warehouseId,
                'query' => $term,
                'data' => [],
            ]);
        }

        $items = WmItemmaster::query()
            ->where('warehouse_id', $warehouseId)
            ->where(function ($q) use ($term) {
                $q->where('itemcode', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhere('eachbarcode', 'like', "%{$term}%")
                    ->orWhere('handlingunitbarcode', 'like', "%{$term}%");
            })
            ->orderBy('itemcode')
            ->limit(50)
            ->get([
                'id',
                'warehouse_id',
                'itemcode',
                'description',
                'eachbarcode',
                'handlingunitbarcode',
                'handlingunit',
                'eachuom',
                'unitweight',
            ]);

        return response()->json([
            'success' => true,
            'warehouse_id' => (int) $warehouseId,
            'query' => $term,
            'data' => $items,
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string'
        ]);

        $receipt = WmReceiptheader::where('warehouse_id', $request->user()->warehouse_id)
            ->findOrFail($id);
        $receipt->update([
            'status' => $request->status
        ]);

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'update_status',
            'auditable_type' => WmReceiptheader::class,
            'auditable_id' => $id,
            'old_values' => ['status' => $receipt->getOriginal('status')],
            'new_values' => ['status' => $receipt->status],
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => $request->ip(),
        ]);

            return redirect()->back()
                ->with('success', 'Status  successfully updated!');


    }
}
