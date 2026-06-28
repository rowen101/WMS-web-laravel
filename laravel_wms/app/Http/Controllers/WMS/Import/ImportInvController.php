<?php

namespace App\Http\Controllers\WMS\Import;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Inertia\Inertia;
use App\Models\Wms\Wm_ImportInventory;
use App\Models\Wms\WmWarehouse;
use App\Models\Wms\WmItemmaster;
use App\Models\Wms\WmUnitofmeasure;
use App\Models\Wms\WmSupplier;
use App\Models\Wms\WmReceiptheader;
use App\Models\Wms\WmReceiptdetail;
use App\Models\Wms\WmLabel;
use App\Models\Wms\WmLocation;
use App\Models\Wms\WmInventory;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ImportInvController extends Controller
{
    public function index(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }

        $data = Wm_ImportInventory::where('warehouse_id', $warehouseId)->first();

        return Inertia::render('WMS/import/inventory/index', [
            'data' => $data
        ]);
    }

    public function getColumnConfig(Request $request)
    {
        try {
            $recordModel = $request->all();
            $warehouseId = $recordModel['warehouseId'] ?? $request->input('warehouseId');

            $recordModel['warehouse_id'] = $warehouseId;
            unset($recordModel['warehouseId']);

            if (!$warehouseId) {
                return redirect()->back()->withErrors(['error' => 'Warehouse ID is missing']);
            }

            $existingRecord = Wm_ImportInventory::where('warehouse_id', $warehouseId)->first();

            if ($existingRecord) {
                $existingRecord->update($recordModel);
            } else {
                Wm_ImportInventory::create($recordModel);
            }

            return redirect()->back()->with('success', 'Column configuration saved successfully');
        } catch (\Exception $ex) {
            return redirect()->back()->withErrors(['error' => 'An error occurred: ' . $ex->getMessage()]);
        }
    }

    public function importinv(Request $request)
{
    try {
        $records = $request->input('data');
        $warehouseId = $request->query('warehouseId') ?? $request->user()->warehouse_id;

        if (empty($records) || !is_array($records)) {
            return redirect()->back()->withErrors(['message' => 'No data provided']);
        }

        // Get warehouse type
        $warehouse = WmWarehouse::where('id', $warehouseId)->select('warehouse_type')->first();
        if (!$warehouse) {
            return redirect()->back()->with('error', "Warehouse not found for ID: {$warehouseId}");
        }

        $isDryWarehouse = ($warehouse->warehouse_type === 'dry');
        $forceSplitLot = !$isDryWarehouse;

        // Check if Document No or Reference No already exists
        $firstRecord = $records[0];
        $documentNo = $firstRecord['documentno'] ?? null;
        $referenceNo = $firstRecord['referenceno'] ?? null;

        if ($documentNo) {
            $exists = WmReceiptheader::where('documentno', $documentNo)
                ->where('warehouse_id', $warehouseId)
                ->exists();
            if ($exists) {
                return redirect()->back()->with('error', "Document No '{$documentNo}' already exists.");
            }
        }

        if ($referenceNo) {
            $exists = WmReceiptheader::where('referenceno', $referenceNo)
                ->where('warehouse_id', $warehouseId)
                ->exists();
            if ($exists) {
                return redirect()->back()->with('error', "Reference No '{$referenceNo}' already exists.");
            }
        }

        // First, get all unique itemcodes and check which ones need split lot
        $uniqueItemCodes = array_unique(array_column($records, 'itemcode'));
        $splitLotItems = []; // Store itemcodes that need split lot

        foreach ($uniqueItemCodes as $itemCode) {
            $item = WmItemmaster::where('itemcode', $itemCode)
                ->where('warehouse_id', $warehouseId)
                ->select('id', 'description')
                ->first();

            if (!$item) {
                return redirect()->back()->with('error', "ItemCode '{$itemCode}' not found in warehouse {$warehouseId}. Process stopped.");
            }

            // Check if this item requires split lot (based on description pattern)
            if ($forceSplitLot) {
                $splitLotItems[$itemCode] = true;
            } else {
                $splitLotPatterns = [
                    '(split lot)',
                    'SPLIT LOT',
                    'PERISHABLE',
                ];

                $isSplitLot = false;
                foreach ($splitLotPatterns as $pattern) {
                    if (stripos($item->description, $pattern) !== false) {
                        $isSplitLot = true;
                        break;
                    }
                }
                $splitLotItems[$itemCode] = $isSplitLot;
            }
        }

        // Count occurrences of each itemcode to identify duplicates
        $itemCodeCounts = [];
        foreach ($records as $record) {
            $itemCode = $record['itemcode'];
            if (!isset($itemCodeCounts[$itemCode])) {
                $itemCodeCounts[$itemCode] = 0;
            }
            $itemCodeCounts[$itemCode]++;
        }

        // Track how many times we've processed each itemcode
        $itemCodeProcessed = [];

        // Validate all records
        $processedRecords = [];
        foreach ($records as $index => $record) {
            $record['warehouse_id'] = $warehouseId;

            // Get item info
            $item = WmItemmaster::where('itemcode', $record['itemcode'])
                ->where('warehouse_id', $warehouseId)
                ->select('id', 'description')
                ->first();

            if (!$item) {
                return redirect()->back()->with('error', "Row " . ($index + 1) . ": ItemCode '{$record['itemcode']}' not found.");
            }

            $record['item_id'] = $item->id;
            $record['item_description'] = $item->description;
            $record['is_split_lot'] = $splitLotItems[$record['itemcode']] ?? false;

            // Track occurrence number for this itemcode
            if (!isset($itemCodeProcessed[$record['itemcode']])) {
                $itemCodeProcessed[$record['itemcode']] = 0;
            }
            $itemCodeProcessed[$record['itemcode']]++;
            $record['occurrence_number'] = $itemCodeProcessed[$record['itemcode']];

            if (!empty($record['quantityuom'])) {
                $uomExists = WmUnitofmeasure::where('shortname', $record['quantityuom'])->exists();
                if (!$uomExists) {
                    return redirect()->back()->with('error', "Row " . ($index + 1) . ": HandlingUnit '{$record['quantityuom']}' invalid.");
                }
            }

            // Get location ID
            $locationId = WmLocation::where('loccode', $record['loccode'])->value('id');
            if (!$locationId) {
                return redirect()->back()->with('error', "Row " . ($index + 1) . ": Location '{$record['loccode']}' not found");
            }
            $record['location_id'] = $locationId;

            // Validate Lot and Dates
            if (empty($record['lotnum']) || empty($record['itemcode'])) {
                return redirect()->back()->with('error', "Row " . ($index + 1) . ": Empty lot number or item code.");
            }

            try {
                $datesResult = DB::selectOne("SELECT f_GetItemMfgExpiry(?, ?) as result", [$record['lotnum'], $record['itemcode']]);
            } catch (\Illuminate\Database\QueryException $e) {
                return redirect()->back()->with('error', "Row " . ($index + 1) . ": Invalid Lot Number '{$record['lotnum']}'.");
            }

            if (!$datesResult || !$datesResult->result) {
                return redirect()->back()->with('error', "Row " . ($index + 1) . ": No expiry date found for Lot {$record['lotnum']}");
            }

            $dates = json_decode($datesResult->result, true);
            $record['expiryDate'] = $dates['ExpDate'] ?? null;
            $record['manufacturingDate'] = $dates['MfgDate'] ?? null;

            $processedRecords[] = $record;
        }

        // Get Supplier
        $firstRecord = $records[0];
        $supplier = WmSupplier::where('supcode', $firstRecord['supcode'] ?? null)
            ->orderBy('id')
            ->select('id', 'supname')
            ->first();

        if (!$supplier) {
            return redirect()->back()->with('error', "No supplier found for code: " . ($firstRecord['supcode'] ?? 'N/A'));
        }

        DB::beginTransaction();

        // Insert Receipt Header
        $receiptHeader = WmReceiptheader::create([
            'warehouse_id' => $warehouseId,
            'poheader_id' => 0,
            'receiptdate' => Carbon::now()->toDateString(),
            'receipttype' => 'R01',
            'referenceno' => $firstRecord['referenceno'] ?? null,
            'documentno' => $firstRecord['documentno'] ?? null,
            'supplier_id' => $supplier->id,
            'supname' => $supplier->supname,
            'remarks' => $firstRecord['remarks'] ?? null,
            'recordsource' => 'WEB',
            'status' => 'C',
            'createdby' => $firstRecord['createdby'] ?? ($request->user()->username ?? 'system'),
            'created_at' => Carbon::now(),
        ]);

        if (!$receiptHeader) {
            DB::rollBack();
            return redirect()->back()->with('error', "Failed to create receipt header.");
        }

        // Group records by itemcode for non-split lot items only
        // For split lot items, we'll process each record individually
        $nonSplitLotRecords = [];
        $splitLotRecords = [];

        foreach ($processedRecords as $record) {
            if ($record['is_split_lot']) {
                $splitLotRecords[] = $record;
            } else {
                $nonSplitLotRecords[] = $record;
            }
        }

        // Handle NON-SPLIT LOT items: Group by itemcode and sum quantities
        $groupedNonSplitRecords = collect($nonSplitLotRecords)->groupBy('itemcode');

        foreach ($groupedNonSplitRecords as $itemCode => $group) {
            $totalQuantity = $group->sum('quantity');
            $firstGroupRecord = $group->first();
            $itemId = $firstGroupRecord['item_id'];
            $itemDescription = $firstGroupRecord['item_description'];

            $receiptDetail = WmReceiptdetail::create([
                'receiptheader_id' => $receiptHeader->id,
                'itemmaster_id' => $itemId,
                'podetail_id' => 0,
                'description' => $itemDescription,
                'qtyreceived' => $totalQuantity,
                'qtyuom' => $firstGroupRecord['quantityuom'] ?? null,
                'qtyconfirmed' => $totalQuantity,
                'total_unitweight' => $firstGroupRecord['totalunitweight'] ?? 0,
            ]);

            $receiptDetailId = $receiptDetail->id;

            foreach ($group as $record) {
                $label = WmLabel::create([
                    'warehouse_id' => $warehouseId,
                    'lastmovement_id' => 0,
                    'receiptheader_id' => $receiptHeader->id,
                    'receiptdetail_id' => $receiptDetailId,
                    'itemmaster_id' => $itemId,
                    'referenceno' => $record['referenceno'] ?? null,
                    'labeltype' => 'GI',
                    'remarks' => 'Auto created',
                    'islock' => 0,
                    'isvirtual' => 0,
                    'printcount' => 0,
                    'issysdefault' => 0,
                    'printerId' => 0,
                    'createdby' => $record['createdby'] ?? null,
                    'created_at' => Carbon::now(),
                ]);

                if (!$label) {
                    throw new \Exception("Failed to create label.");
                }

                WmInventory::create([
                    'warehouse_id' => $warehouseId,
                    'location_id' => $record['location_id'],
                    'label_id' => $label->id,
                    'receiptdetail_id' => $receiptDetailId,
                    'issuancedetail_id' => 0,
                    'itemmaster_id' => $itemId,
                    'lastmovement_id' => 0,
                    'quantity' => $record['quantity'],
                    'quantityuom' => $record['quantityuom'],
                    'total_unitweight' => $record['totalunitweight'] ?? 0,
                    'prioritydate' => Carbon::now()->toDateString(),
                    'expirydate' => $record['expiryDate'],
                    'manufacturingdate' => $record['manufacturingDate'],
                    'lotnum' => $record['lotnum'],
                    'recordsource' => 'WEB',
                    'status' => 'G',
                    'quantityposted' => $record['quantity'],
                    'cyclecountqty' => 0,
                    'createdby' => $record['createdby'] ?? ($request->user()->username ?? 'system'),
                    'created_at' => Carbon::now(),
                ]);
            }
        }

        // Handle SPLIT LOT items: Each record gets its own receipt detail
        // For same itemcode: 1st row keeps original description, 2nd+ rows get "(split lot)" appended
        $itemCodeFirstProcessed = [];

        foreach ($splitLotRecords as $record) {
            $itemId = $record['item_id'];
            $itemDescription = $record['item_description'];

            // Determine if this is the first occurrence of this itemcode
            $isFirstOccurrence = !isset($itemCodeFirstProcessed[$record['itemcode']]);

            // Set description based on occurrence
            if ($isFirstOccurrence) {
                // First row: keep original description without (split lot)
                $finalDescription = $itemDescription;
                // Remove (split lot) if it exists in the original description
                $finalDescription = str_ireplace('(split lot)', '', $finalDescription);
                $finalDescription = trim($finalDescription);
            } else {
                // 2nd, 3rd, etc. rows: add (split lot) to description
                $finalDescription = $itemDescription;
                // Add (split lot) if not already present
                if (stripos($finalDescription, '(split lot)') === false) {
                    $finalDescription = $finalDescription . ' (split lot)';
                }
            }

            // Mark this itemcode as processed
            $itemCodeFirstProcessed[$record['itemcode']] = true;

            $receiptDetail = WmReceiptdetail::create([
                'receiptheader_id' => $receiptHeader->id,
                'itemmaster_id' => $itemId,
                'podetail_id' => 0,
                'description' => $finalDescription,
                'qtyreceived' => $record['quantity'],
                'qtyuom' => $record['quantityuom'] ?? null,
                'qtyconfirmed' => $record['quantity'],
                'total_unitweight' => $record['totalunitweight'] ?? 0,
            ]);

            $receiptDetailId = $receiptDetail->id;

            $label = WmLabel::create([
                'warehouse_id' => $warehouseId,
                'lastmovement_id' => 0,
                'receiptheader_id' => $receiptHeader->id,
                'receiptdetail_id' => $receiptDetailId,
                'itemmaster_id' => $itemId,
                'referenceno' => $record['referenceno'] ?? null,
                'labeltype' => 'GI',
                'remarks' => $isFirstOccurrence ? 'Auto created' : 'Auto created - Split Lot',
                'islock' => 0,
                'isvirtual' => 0,
                'printcount' => 0,
                'issysdefault' => 0,
                'printerId' => 0,
                'createdby' => $record['createdby'] ?? null,
                'created_at' => Carbon::now(),
            ]);

            if (!$label) {
                throw new \Exception("Failed to create label.");
            }

            WmInventory::create([
                'warehouse_id' => $warehouseId,
                'location_id' => $record['location_id'],
                'label_id' => $label->id,
                'receiptdetail_id' => $receiptDetailId,
                'issuancedetail_id' => 0,
                'itemmaster_id' => $itemId,
                'lastmovement_id' => 0,
                'quantity' => $record['quantity'],
                'quantityuom' => $record['quantityuom'],
                'total_unitweight' => $record['totalunitweight'] ?? 0,
                'prioritydate' => Carbon::now()->toDateString(),
                'expirydate' => $record['expiryDate'],
                'manufacturingdate' => $record['manufacturingDate'],
                'lotnum' => $record['lotnum'],
                'recordsource' => 'WEB',
                'status' => 'G',
                'quantityposted' => $record['quantity'],
                'cyclecountqty' => 0,
                'createdby' => $record['createdby'] ?? ($request->user()->username ?? 'system'),
                'created_at' => Carbon::now(),
            ]);
        }

        DB::commit();
        return redirect()->back()->with('success', 'Import successful. ' . count($nonSplitLotRecords) . ' items grouped, ' . count($splitLotRecords) . ' items processed with split lot logic.');

    } catch (\Exception $ex) {
        DB::rollBack();
        return redirect()->back()->with('error', 'Import failed: ' . $ex->getMessage());
    }
}
}
