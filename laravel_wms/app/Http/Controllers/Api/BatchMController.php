<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wms\Views\ViewWmInventoryrecord;
use Illuminate\Http\Request;
use App\Models\Wms\WmReceiptdetail;
use App\Models\Wms\WmLabel;
use App\Models\Wms\WmItemmaster;
use App\Models\Wms\WmMovement;
use App\Models\Wms\WmLocation;
use App\Models\Wms\WmReceiptheader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BatchMController extends Controller
{
    public function index(Request $request)
    {
        $warehouseId = $request->query('warehouseId');

        if (!$warehouseId) {
            return response()->json(['message' => 'Warehouse ID is required'], 400);
        }

        $receipts = WmReceiptheader::where('warehouse_id', $warehouseId)
            ->whereIn('status', ['O', 'P'])
            ->orderBy('created_at', 'desc')
            ->get();

        $data = $receipts->map(function ($receipt) {
            return [
                'id' => $receipt->id,
                'receiptno' => $receipt->receiptno,
                'warehouse_id' => $receipt->warehouse_id,
                'poheader_id' => $receipt->poheader_id,
                'receiptdate' => $receipt->receiptdate ? $receipt->receiptdate->toIso8601String() : null,
                'receipttype' => $receipt->receipttype,
                'referenceno' => $receipt->referenceno,
                'documentno' => $receipt->documentno,
                'documentdate' => $receipt->documentdate ? $receipt->documentdate->toIso8601String() : null,
                'supplier_id' => $receipt->supplier_id,
                'supname' => $receipt->supname,
                'deliveryno' => $receipt->deliveryno,
                'trucker' => $receipt->trucker,
                'plateno' => $receipt->plateno,
                'cvno' => $receipt->cvno,
                'driver' => $receipt->driver,
                'arrivaldate' => $receipt->arrivaldate ? $receipt->arrivaldate->toIso8601String() : null,
                'unloadingstart' => $receipt->unloadingstart ? $receipt->unloadingstart->toIso8601String() : null,
                'unloadingfinish' => $receipt->unloadingfinish ? $receipt->unloadingfinish->toIso8601String() : null,
                'remarks' => $receipt->remarks,
                'recordsource' => $receipt->recordsource,
                'status' => $receipt->status,
                'createdby' => $receipt->createdby,
                'updatedby' => $receipt->updatedby,
                'created_at' => $receipt->created_at ? $receipt->created_at->toIso8601String() : null,
                'updated_at' => $receipt->updated_at ? $receipt->updated_at->toIso8601String() : null,
            ];
        });

        return response()->json($data);
    }

    /**
     * Store or update receipt detail and trigger batch confirmation
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'receiptheader_id' => 'required|integer',
            'podetail_id' => 'nullable|integer',
            'itemmaster_id' => 'required|integer',
            'description' => 'required|string',
            'qtyreceived' => 'required|numeric',
            'qtyuom' => 'required|string',
            'qtyconfirmed' => 'required|numeric',
            'lotno' => 'nullable|string',
            'mfgdate' => 'nullable|date',
            'expirydate' => 'nullable|date',
            'remarks' => 'nullable|string',
            'pallet_id' => 'nullable|integer',
        ]);

        $receiptheaderId = $validated['receiptheader_id'];
        $itemmasterId = $validated['itemmaster_id'];
        $description = $validated['description'];
        $qtyreceived = $validated['qtyreceived'];
        $qtyconfirmed = $validated['qtyconfirmed'];
        $qtyuom = $validated['qtyuom'];
        $podetailId = $validated['podetail_id'] ?? 0;
        $warehouseId = $request->user()->warehouse_id ?? 0;
        $createdBy = $request->user()->name ?? 'API';
        $autoPrint = filter_var($request->input('autoprint', false), FILTER_VALIDATE_BOOLEAN);

        try {
            DB::beginTransaction();

            // 1. Manage Receipt Detail
            $existingDetail = WmReceiptdetail::where('receiptheader_id', $receiptheaderId)
                ->where('itemmaster_id', $itemmasterId)
                ->where('description', $description)
                ->first();

            $receiptDetailId = 0;

            if ($existingDetail) {
                // Update existing
                $existingDetail->qtyreceived += $qtyreceived;
                $existingDetail->qtyconfirmed += $qtyconfirmed;
                $existingDetail->save();
                $receiptDetailId = $existingDetail->id;
            } else {
                // Create new
                $newDetail = new WmReceiptdetail();
                $newDetail->receiptheader_id = $receiptheaderId;
                $newDetail->podetail_id = $podetailId;
                $newDetail->itemmaster_id = $itemmasterId;
                $newDetail->description = $description;
                $newDetail->qtyreceived = $qtyreceived;
                $newDetail->qtyuom = $qtyuom;
                $newDetail->qtyconfirmed = $qtyconfirmed;
                $newDetail->save();
                $receiptDetailId = $newDetail->id;
            }

            // 2. Find Receiving Location
            $dblocationto = WmLocation::where('warehouse_id', $warehouseId)
                ->where('locationtype', 'RECEIVING')
                ->orderBy('id')
                ->first();

            if (!$dblocationto) {
                // Fallback or error if no receiving location
                // For now, let's assume one exists or use a default if critical
                throw new \Exception('Receiving location not found');
            }

            // 3. Create WmMovement
            $movement = WmMovement::create([
                'warehouse_id' => $warehouseId,
                'inventory_id' => 0,
                'receiptdetail_id' => $receiptDetailId,
                'issuancedetail_id' => 0,
                'locationto_id' => $dblocationto->id,
                'locationfrom_id' => null, // null for inbound? or 0? Model casts allow null?
                'transaction_id' => 0,
                'picklist_id' => 0,
                'labelto_id' => 0,
                'movementcode' => 'RR',
                'moveqty' => $qtyconfirmed,
                'moveuom' => $qtyuom,
                'moveupdatetime' => now(),
                'movedowndatetime' => now(), // Model uses movedowndatetime
                'status' => 'O',
                'processingtype' => 'WEB',
                'createdby' => $createdBy,
                'qtyconfirmed' => $qtyconfirmed,
                'lotconfirmed' => $validated['lotno'] ?? null,
                'lotnum' => $validated['lotno'] ?? null,
                'expirydate' => isset($validated['expirydate']) ? date('Y-m-d H:i:s', strtotime($validated['expirydate'])) : null,
                'manufacturingdate' => isset($validated['mfgdate']) ? date('Y-m-d H:i:s', strtotime($validated['mfgdate'])) : null,
                'inventorystatus' => 'G', // Default Good
                'pallet_id' => $validated['pallet_id'] ?? null,
            ]);

            // 4. Call Stored Procedure
            // Get extra details needed for SP
            $receiptHeader = WmReceiptheader::find($receiptheaderId);
            $receiptNo = $receiptHeader ? $receiptHeader->receiptno : '';
            $itemMaster = WmItemmaster::find($itemmasterId);
            $itemCode = $itemMaster ? $itemMaster->itemcode : '';
            $locCode = $dblocationto->loccode;

            DB::select('CALL sproc_100_confirm_receipt(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $movement->id,
                $receiptDetailId,
                $warehouseId,
                $receiptNo,
                $itemCode,
                $qtyreceived,
                $qtyconfirmed,
                $qtyuom,
                $validated['lotno'] ?? '',
                isset($validated['expirydate']) ? date('Y-m-d H:i:s', strtotime($validated['expirydate'])) : null,
                isset($validated['mfgdate']) ? date('Y-m-d H:i:s', strtotime($validated['mfgdate'])) : null,
                $createdBy,
                now(),
                $locCode,
                $remarks ?? '',
                $validated['pallet_id'] ?? null
            ]);

            // 5. Delete WmMovement (Cleanup as per instruction)
            WmMovement::where('warehouse_id', $warehouseId)
                ->where('receiptdetail_id', $receiptDetailId)
                ->where('moveqty', $qtyconfirmed)
                ->where('moveuom', $qtyuom)
                ->where('movementcode', 'RR')
                ->delete();

            // 6. Update printerId on wm_label if autoprint is enabled
            $label = WmLabel::where('referenceno', $receiptNo)
                ->where('warehouse_id', $warehouseId)
                ->first();
            $labelNo = $label?->labelno ?? null;

            if ($autoPrint && $label) {
                $printerId = DB::table('wm_printeruser')
                    ->where('user_id', $request->user()->id ?? 0)
                    ->value('printer_id');
                if ($printerId) {
                    $label->printerId = $printerId;
                    $label->save();
                }
            }

            try {
                DB::commit();
            } catch (\Exception $e) {
                // Ignore "There is no active transaction" error if SP already committed
                if (!str_contains($e->getMessage(), 'no active transaction')) {
                    throw $e;
                }
            }

            return response()->json([
                'message' => 'Batch confirmed successfully',
                'labelno' => $labelNo,
                'data' => $existingDetail ?? $newDetail // Return the receipt detail
            ], 200);

        } catch (\Exception $e) {
            try {
                DB::rollBack();
            } catch (\Exception $ex) {
                // Ignore rollback errors if transaction is already gone
            }
            Log::error('Batch store error: ' . $e->getMessage());
            return response()->json(['message' => 'Error processing batch: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Search for items
     */
    public function searchItem(Request $request)
    {
        $query = $request->input('query');

        if (!$query) {
            return response()->json([]);
        }

        $warehouseId = $request->user()->warehouse_id ?? null;
        if (!$warehouseId) {
            return response()->json(['message' => 'Warehouse not set for user'], 400);
        }

        $items = WmItemmaster::query()
            ->where('warehouse_id', $warehouseId)
            ->where('itemcode', 'LIKE', "%{$query}%")
            ->orWhere('description', 'LIKE', "%{$query}%")
            ->orWhere('handlingunitbarcode', 'LIKE', "%{$query}%")
            ->orWhere('eachbarcode', 'LIKE', "%{$query}%")
            ->take(20)
            ->get();

        return response()->json($items);
    }

    /**
     * Get item manufacturing and expiry dates
     */
    public function getItemDates(Request $request)
    {
        $lotno = $request->input('lotno');
        $itemcode = $request->input('itemcode');

        if (!$lotno || !$itemcode) {
            return response()->json(['error' => 'lotno and itemcode are required'], 400);
        }

        try {
            // Using MySQL function call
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

    public function batcinfo(Request $request)
    {
         $labelNo = trim((string)$request->query('labelno', ''));
        if ($labelNo === '') {
            return response()->json(['message' => 'labelno is required'], 400);
        }

        $warehouseId = $request->user()->warehouse_id ?? null;
        if (!$warehouseId) {
            return response()->json(['message' => 'Warehouse not set for user'], 400);
        }

        $row = ViewWmInventoryrecord::query()
            ->where('warehouse_id', $warehouseId)
            ->where('labelno', $labelNo)
            ->first();

        if (!$row) {
            return response()->json(['message' => 'Label not found'], 404);
        }

        return response()->json([
            'inventory_id' => (int)$row->inventory_id,
            'warehouse_id' => (int)$row->warehouse_id,
            'labelno' => $row->labelno,
            'itemcode' => $row->itemcode ?? null,
            'description' => $row->description ?? null,
            'quantity' => $row->quantity !== null ? (float)$row->quantity : 0,
            'quantityuom' => $row->quantityuom ?? null,
            'loccode' => $row->loccode ?? null,
            'locationtype' => $row->locationtype ?? null,
        ]);
    }
}
