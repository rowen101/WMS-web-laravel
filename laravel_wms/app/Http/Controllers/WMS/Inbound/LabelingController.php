<?php

namespace App\Http\Controllers\WMS\Inbound;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\Wms\WmReceiptheader;
use App\Models\Wms\WmMovement;
use App\Models\Wms\WmItemmaster;
use App\Models\Wms\WmLocation;
use App\Models\Wms\WmLabel;
use App\Models\Wms\WmInventory;
use App\Models\Wms\WmMovementhistory;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LabelingController extends Controller
{
    /**
     * Display the batch tagging index page
     */



public function index(Request $request): Response
{
    $warehouseId = $request->user()->warehouse_id;

    try {
        $receiptHeaders = WmReceiptheader::with(['receiptDetails.itemMaster'])
            ->where('warehouse_id', $warehouseId)
            ->where('status', 'O') // Open status
            ->whereHas('receiptDetails', function ($query) {
                $query->whereNotExists(function ($subQuery) {
                    $subQuery->select(DB::raw(1))
                        ->from('wm_movement as m')
                        ->whereColumn('m.receiptdetail_id', 'wm_receiptdetail.id')
                        ->where('m.movementcode', 'RR');
                });
            })
            ->get()
            ->map(function ($header) {
                $details = $header->receiptDetails->filter(function ($detail) {
                    return !WmMovement::where('receiptdetail_id', $detail->id)
                        ->where('movementcode', 'RR')
                        ->exists();
                })->map(function ($detail) {
                    $item = $detail->itemMaster;

                    return [
                        'id' => $detail->id,
                        'receiptheader_id' => $detail->receiptheader_id,
                        'podetail_id' => $detail->podetail_id,
                        'itemmaster_id' => $detail->itemmaster_id,
                        'itemcode' => $item->itemcode ?? '',
                        'shelflifeunit' => $item->shelflifeunit ?? '',
                        'shelflife' => $item->shelflife ?? null,
                        'description' => $item->description ?? '',
                        'unitqtyperbatch' => $item->unitqtyperbatch ?? null,
                        'unitweight' => $item->unitweight ?? null,
                        'lotformat' => $item->lotformat ?? '',
                        'qtyreceived' => $detail->qtyreceived,
                        'qtybatch' => $detail->qtyreceived,
                        'qtyuom' => $detail->qtyuom,
                        'linnum' => $detail->linnum,
                        'total_unitweight' => $detail->total_unitweight ? (float)$detail->total_unitweight : 0,
                        'qtyconfirmed' => $detail->qtyconfirmed,
                        'batchfindstrategy' => $item->batchfindstrategy ?? '',
                        'lotfordate' => $item->lotfordate ?? null,
                        'lotformatdate' => $item->lotformatdate ?? null,
                    ];
                });

                return [
                    'id' => $header->id,
                    'receiptno' => $header->receiptno,
                    'warehouse_id' => $header->warehouse_id,
                    'poheader_id' => $header->poheader_id,
                    'receiptdate' => $header->receiptdate,
                    'receipttype' => $header->receipttype,
                    'referenceno' => $header->referenceno,
                    'documentno' => $header->documentno,
                    'documentdate' => $header->documentdate,
                    'supplier_id' => $header->supplier_id,
                    'supname' => $header->supname,
                    'deliveryno' => $header->deliveryno,
                    'trucker' => $header->trucker,
                    'plateno' => $header->plateno,
                    'cvno' => $header->cvno,
                    'driver' => $header->driver,
                    'arrivaldate' => $header->arrivaldate,
                    'unloadingstart' => $header->unloadingstart,
                    'unloadingfinish' => $header->unloadingfinish,
                    'remarks' => $header->remarks,
                    'total_receivedweight' => $header->total_receivedweight ? (float)$header->total_receivedweight : 0,
                    'recordsource' => $header->recordsource,
                    'status' => $header->status,
                    'createdby' => $header->createdby,
                    'created' => $header->created_at,
                    'Details' => $details->values()->toArray()
                ];
            });

        return Inertia::render('WMS/inbound/labeling/index', [
            'receiptHeaders' => $receiptHeaders,
        ]);
    } catch (\Exception $e) {
        Log::error('Error fetching receipt headers: ' . $e->getMessage());
        return Inertia::render('WMS/inbound/labeling/index', [
            'receiptHeaders' => [],
            'error' => 'Internal server error'
        ]);
    }
}

    /**
     * Get a specific receipt header with details
     * Equivalent to GET: api/Batch/{id}
     */
    public function show($id)
    {
        try {
            $receiptHeader = WmReceiptheader::with(['receiptDetails.itemMaster'])
                ->findOrFail($id);

            $details = $receiptHeader->receiptDetails->map(function ($detail) {
                $item = $detail->itemMaster;

                return [
                    'id' => $detail->id,
                    'receiptheader_id' => $detail->receiptheader_id,
                    'podetail_id' => $detail->podetail_id,
                    'itemmaster_id' => $detail->itemmaster_id,
                    'itemcode' => $item->itemcode ?? '',
                    'description' => $item->description ?? '',
                    'qtyreceived' => $detail->qtyreceived,
                    'qtyuom' => $detail->qtyuom,
                    'linnum' => $detail->linnum,
                    'qtyconfirmed' => $detail->qtyconfirmed
                ];
            });

            $response = [
                'id' => $receiptHeader->id,
                'receiptno' => $receiptHeader->receiptno,
                'warehouse_id' => $receiptHeader->warehouse_id,
                'poheader_id' => $receiptHeader->poheader_id,
                'receiptdate' => $receiptHeader->receiptdate,
                'receipttype' => $receiptHeader->receipttype,
                'referenceno' => $receiptHeader->referenceno,
                'documentno' => $receiptHeader->documentno,
                'documentdate' => $receiptHeader->documentdate,
                'supplier_id' => $receiptHeader->supplier_id,
                'supname' => $receiptHeader->supname,
                'deliveryno' => $receiptHeader->deliveryno,
                'trucker' => $receiptHeader->trucker,
                'plateno' => $receiptHeader->plateno,
                'cvno' => $receiptHeader->cvno,
                'driver' => $receiptHeader->driver,
                'arrivaldate' => $receiptHeader->arrivaldate,
                'unloadingstart' => $receiptHeader->unloadingstart,
                'unloadingfinish' => $receiptHeader->unloadingfinish,
                'remarks' => $receiptHeader->remarks,
                'recordsource' => $receiptHeader->recordsource,
                'status' => $receiptHeader->status,
                'createdby' => $receiptHeader->createdby,
                'createdate' => $receiptHeader->createdate,
                'Details' => $details->toArray()
            ];

            return response()->json($response);
        } catch (\Exception $e) {
            Log::error('Error fetching receipt header: ' . $e->getMessage());
            return response()->json(['error' => 'Receipt not found'], 404);
        }
    }

    /**
     * Get item manufacturing and expiry dates
     * Equivalent to GET: api/Batch/GetItemDates
     */
    public function getItemDates(Request $request)
    {
        $lotno = $request->input('lotno');
        $itemcode = $request->input('itemcode');

        if (!$lotno || !$itemcode) {
            return response()->json(['error' => 'lotno and itemcode are required'], 400);
        }

        try {
            // Using MySQL function call (not dbo.)
            $result = DB::selectOne(
                "SELECT f_GetItemMfgExpiry(?, ?) as result",
                [$lotno, $itemcode]
            );

            if (!$result || !$result->result) {
                return response()->json(['message' => 'No expiry and manufacturing date information found'], 404);
            }

            // Parse the JSON result from the function
            $dates = json_decode($result->result, true);

            return response()->json([
                'ExpiryDate' => $dates['ExpDate'] ?? null,
                'ManufacturingDate' => $dates['MfgDate'] ?? null
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            // Check for specific error code 1411 (Incorrect datetime value)
            if ($e->getCode() == 'HY000' && str_contains($e->getMessage(), 'Incorrect datetime value')) {
                return response()->json(['message' => 'lotnumber not valid'], 422);
            }
            Log::error('Error getting item dates: ' . $e->getMessage());
            return response()->json(['message' => 'An error occurred: ' . $e->getMessage()], 500);
        } catch (\Exception $e) {
            Log::error('Error getting item dates: ' . $e->getMessage());
            return response()->json(['message' => 'An error occurred: ' . $e->getMessage()], 500);
        }
    }


    public function saveBatch(Request $request)
    {
        try {
            DB::beginTransaction();
            $warehouseId = $request->user()->warehouse_id;

            $dblocationto = WmLocation::where('warehouse_id', $warehouseId)
                ->where('locationtype', 'RECEIVING')
                ->orderBy('id')
                ->first();

            if (!$dblocationto) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Receiving location is not configured for this warehouse.'
                ], 422);
            }

            $validated = $request->validate([
                'receipt_detail_id' => 'required|exists:wm_receiptdetail,id',
                'receiptno' => 'required|string|max:50',
                'receiptdate' => 'required|date',
                'status' => 'nullable|string|max:20',
                'warehouse_id' => 'nullable|numeric',
                'items' => 'required|array|min:1',
                'items.*.itemmaster_id' => 'required|exists:wm_itemmaster,id',
                'items.*.itemcode' => 'required|string|max:50',
                'items.*.qtyreceived' => 'required|numeric|min:0',
                'items.*.qtyconfirmed' => 'required|numeric|min:0',
                'items.*.qtyuom' => 'required|string|max:10',
                'items.*.lotno' => 'nullable|string|max:100',
                'items.*.expiredate' => 'nullable|date',
                'items.*.mfgdate' => 'nullable|date',
                'items.*.invstatus' => 'nullable|string|max:20',
                'items.*.handlingunit' => 'nullable|string|max:50',
                'items.*.unitqtyperbatch' => 'nullable|numeric|min:0',
                'items.*.total_unitweight' => 'nullable|numeric|min:0',
                'items.*.shelflife' => 'nullable|numeric',
                'items.*.shelflifeunit' => 'nullable|string|max:10',
                'items.*.batchfindstrategy' => 'nullable|string|max:50',
                'items.*.lotformat' => 'nullable|string|max:50',
                'items.*.lotformatdate' => 'nullable|string|max:50',
                'createdby' => 'required|string|max:50',
            ]);

            $savedItems = [];

            foreach ($validated['items'] as $itemData) {


                // Create movement record
                $movement = WmMovement::create([
                    'warehouse_id' => $warehouseId,
                    'inventory_id' => 0,
                    'receiptdetail_id' => $validated['receipt_detail_id'],
                    'issuancedetail_id' => 0,
                    'locationto_id' => $dblocationto->id,
                    'locationfrom_id' => null,
                    'transaction_id' => 0,
                    'piclist_id' => 0,
                    'labelto_id' => 0,
                    'movementcode' => 'RR',
                    'moveqty' => $itemData['qtyconfirmed'],
                    'moveuom' => $itemData['qtyuom'],
                    'moveupdatetime' => now(),
                    'movedowndate' => now(),
                    'status' => 'O',
                    'total_unitweight' => $itemData['total_unitweight'],
                    'processingtype' => 'WEB',
                    'createdby' => $validated['createdby'],
                    'qtyconfirmed' => $itemData['qtyconfirmed'],
                    'lotconfirmed' => $itemData['lotno'] ?? null,
                    'lotnum' => $itemData['lotno'] ?? null,
                    'expirydate' => $itemData['expiredate'] ?? null,
                    'manufacturingdate' => $itemData['mfgdate'] ?? null,
                    'inventorystatus' => $itemData['invstatus'] ?? 'G',
                ]);

                // Update receipt detail
                $receiptDetail = \App\Models\Wms\WmReceiptdetail::find($validated['receipt_detail_id']);
                if ($receiptDetail) {
                    $receiptDetail->qtyconfirmed += $itemData['qtyconfirmed'];
                    $receiptDetail->save();
                }

                $savedItems[] = [
                    'movement_id' => $movement->id,
                ];
            }

            DB::commit();

            Audit::create([
                'user_type' => get_class($request->user()),
                'user_id' => $request->user()->id,
                'event' => 'create',
                'auditable_type' => WmMovement::class,
                'auditable_id' => $movement->id,
                'old_values' => null,
                'new_values' => $movement->toArray(),
                'url' => $request->fullUrl(),
                'user_agent' => $request->userAgent(),
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Batch items saved successfully',
                'data' => $savedItems,
                'total_items' => count($savedItems)
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'error' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'error' => 'Failed to save batch items',
                'message' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }





    // Add this method to your BatchTaggingController
public function getReceiptDetails($receiptno)
{

    try {
        $receiptHeader = WmReceiptheader::with(['receiptDetails' => function($query) {
            $query->whereNotExists(function ($subQuery) {
                $subQuery->select(DB::raw(1))
                    ->from('wm_movement as m')
                    ->whereColumn('m.receiptdetail_id', 'wm_receiptdetail.id')
                    ->where('m.movementcode', 'RR');
            });
        }])
        ->where('receiptno', $receiptno)
        ->firstOrFail();

        // Filter details that don't have movement records
        $details = $receiptHeader->receiptDetails->filter(function ($detail) {
            return !WmMovement::where('receiptdetail_id', $detail->id)
                ->where('movementcode', 'RR')
                ->exists();
        })->map(function ($detail) {
            $item = $detail->itemMaster;
            return [
                'id' => $detail->id,
                'itemmaster_id' => $detail->itemmaster_id,
                'itemcode' => $item->itemcode ?? '',
                'shelflifeunit' => $item->shelflifeunit ?? '',
                'shelflife' => $item->shelflife ?? null,
                'description' => $item->description ?? '',
                'qtyreceived' => (float) $detail->qtyreceived,
                'qtyuom' => $detail->qtyuom ?? '',
                'qtyconfirmed' => (float) $detail->qtyconfirmed,
                'podetail_id' => $detail->podetail_id,
                'lotno' => $detail->lotno ?? '',
                'expiredate' => $detail->expiredate ? $detail->expiredate->toDateString() : '',
                'mfgdate' => $detail->mfgdate ? $detail->mfgdate->toDateString() : '',
                'invstatus' => $detail->invstatus ?? 'GOOD',
                'handlingunit' => $detail->handlingunit ?? '',
                'lotfordate' => $detail->lotfordate ? $detail->lotfordate->toDateString() : null,
                'batchfindstrategy' => $item->batchfindstrategy ?? '',
                'lotformat' => $item->lotformat ?? '',
                'lotformatdate' => $item->lotformatdate ?? null,
                'unitqtyperbatch' => (float) $item->unitqtyperbatch ?? 0,
                'total_receivedweight' => $item->total_receivedweight,
            ];
        });

        return response()->json([
            'success' => true,
            'receipt' => [
                'receiptno' => $receiptHeader->receiptno,
                'details' => $details->values()->toArray() // Use values() to reset array keys
            ]
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => 'Receipt not found'
        ], 404);
    }
}
    /**
     * Delete batches
     * Equivalent to DELETE: api/Batch
     */
    public function destroy(Request $request)
    {
        $warehouseId = $request->input('warehouse_id');
        $ids = $request->input('ids');

        if (!$warehouseId || $warehouseId <= 0) {
            return response()->json(['error' => 'Valid warehouse ID is required'], 400);
        }

        if (!$ids || !is_array($ids) || empty($ids)) {
            return response()->json(['error' => 'Please provide batch IDs'], 400);
        }

        if (collect($ids)->contains(function ($id) {
            return $id <= 0;
        })) {
            return response()->json(['error' => 'All batch IDs must be positive numbers'], 400);
        }

        try {
            $deletedCount = WmMovement::where('warehouse_id', $warehouseId)
                ->whereIn('id', $ids)
                ->delete();

            if ($deletedCount > 0) {
                return response()->json(['message' => "$deletedCount batch(es) deleted successfully"]);
            } else {
                return response()->json(['error' => 'No matching batches found'], 404);
            }


        } catch (\Exception $e) {
            Log::error('Error deleting batches: ' . $e->getMessage());
            return response()->json(['error' => 'Internal server error'], 500);
        }
    }

    /**
     * Get picklist
     * Equivalent to GET: api/Batch/Picklist
     */
    public function getPicklist(Request $request)
    {
        $warehouseId = $request->input('warehouse_id');

        if (!$warehouseId) {
            return response()->json(['error' => 'warehouse_id is required'], 400);
        }

        try {
            $picklist = WmMovementhistory::with([
                'itemMaster',
                'receiptDetail',
                'receiptDetail.receiptHeader',
                'label',
                'inventory'
            ])
                ->where('movementcode', 'RR')
                ->where('warehouse_id', $warehouseId)
                ->where(function ($query) {
                    $query->whereNotExists(function ($subQuery) {
                        $subQuery->select(DB::raw(1))
                            ->from('wm_movementhistory as mhis')
                            ->whereColumn('mhis.inventory_id', 'wm_movementhistory.inventory_id')
                            ->where('mhis.movementcode', 'PA')
                            ->where(function ($q) {
                                $q->whereColumn('mhis.receiptdetail_id', 'wm_movementhistory.receiptdetail_id')
                                    ->orWhereNull('mhis.receiptdetail_id');
                            });
                    });
                })
                ->get()
                ->map(function ($history) {
                    $item = $history->itemMaster;
                    $detail = $history->receiptDetail;
                    $header = $detail->receiptHeader ?? null;
                    $label = $history->label;
                    $inventory = $history->inventory;
                    $location = $history->locationTo;

                    return [
                        'labelno' => $label->labelno ?? null,
                        'itemcode' => $item->itemcode ?? null,
                        'description' => $item->description ?? null,
                        'moveqty' => $history->moveqty,
                        'moveuom' => $history->moveuom,
                        'lotnum' => $history->lotnum,
                        'manufacturingdate' => $history->manufacturingdate,
                        'expirydate' => $history->expirydate,
                        'inventorystatus' => $history->inventorystatus,
                        'receiptno' => $header->receiptno ?? null,
                        'total_receivedweight' => $header->total_receivedweight ?? 0,
                        'receipt_createdate' => $header->createdate ?? null,
                        'referenceno' => $header->referenceno ?? null,
                        'supname' => $header->supname ?? null,
                        'Createdby' => $header->createdby ?? null,
                        'tagid' => $label->id ?? null,
                        'inventory_id' => $history->inventory_id,
                        'printcount' => $label->printcount ?? 0,
                        'location' => $location->loccode ?? null
                    ];
                })
                ->sortBy('inventory_id')
                ->values()
                ->toArray();

            return response()->json($picklist);
        } catch (\Exception $e) {
            Log::error('Error fetching picklist: ' . $e->getMessage());
            return response()->json(['error' => 'Internal server error'], 500);
        }
    }



}
