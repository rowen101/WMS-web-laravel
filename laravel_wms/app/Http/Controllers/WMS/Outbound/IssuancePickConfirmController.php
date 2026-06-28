<?php

namespace App\Http\Controllers\WMS\Outbound;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use App\Models\Wms\WmCustomer;
use App\Models\Wms\WmInventory;
use App\Models\Wms\WmIssuanceDetail;
use App\Models\Wms\WmIssuanceHeader;
use App\Models\Wms\WmItemmaster;
use App\Models\Wms\WmLabel;
use App\Models\Wms\WmLocation;
use App\Models\Wms\WmMovement;
use App\Models\Wms\WmMovementHistory;
use App\Models\Wms\WmPicklist;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class IssuancePickConfirmController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
       // Get warehouse_id from request (required parameter like API)
        $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }

        if (!$warehouseId) {
            return Inertia::render('WMS/outbound/issuance-request/index', [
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

        $query = WmIssuanceHeader::with(['warehouse', 'customer'])
            ->where('warehouse_id', $warehouseId)
            ->where('status', '!=', 'C')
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
            $sql = "
                SELECT
                    wm.id,
                    itm.id AS itemmaster_id,
                    itm.itemcode,
                    itm.description AS description,
                    sd.qtyuom AS uom,
                    sd.qtyordered AS orderedqty,
                    wm.picklist_id,
                    lbl.labelno,
                    wm.moveqty AS batchqty,
                    inv.lotnum,
                    inv.manufacturingdate,
                    inv.expirydate,
                    wm.inventory_id,
                    inv.status,
                    loc.loccode AS fromlocation,
                    loc.locationtype
                FROM wm_movement wm
                INNER JOIN wm_issuancedetail sd ON wm.issuancedetail_id = sd.id
                LEFT JOIN wm_itemmaster itm ON sd.itemmaster_id = itm.id
                LEFT JOIN wm_inventory inv ON wm.inventory_id = inv.id
                LEFT JOIN wm_label lbl ON inv.label_id = lbl.id
                LEFT JOIN wm_location loc ON inv.location_id = loc.id
                WHERE sd.issuanceheader_id = ?
                ORDER BY wm.id DESC
            ";
            $rows = DB::select($sql, [$issuance->id]);
            $details = array_map(function ($r) {
                return [
                    'id' => (int)($r->id ?? 0),
                    'itemmaster_id' => (int)($r->itemmaster_id ?? 0),
                    'itemcode' => $r->itemcode ?? '',
                    'description' => $r->description ?? '',
                    'qtyuom' => $r->uom ?? '',
                    'qtyordered' => (int)($r->orderedqty ?? 0),
                    'picklist_id' => (int)($r->picklist_id ?? 0),
                    'labelno' => $r->labelno ?? '',
                    'moveqty' => (int)($r->batchqty ?? 0),
                    'lotnum' => $r->lotnum ?? '',
                    'manufacturingdate' => $r->manufacturingdate ?? null,
                    'expirydate' => $r->expirydate ?? null,
                    'inventory_id' => (int)($r->inventory_id ?? 0),
                    'status' => $r->status ?? '',
                    'fromlocation' => $r->fromlocation ?? '',
                    'locationtype' => $r->locationtype ?? '',
                ];
            }, $rows);

            return [
                'id' => $issuance->id,
                'issuanceno' => $issuance->issuanceno,
                'warehouse_id' => $issuance->warehouse_id,
                'customer_id' => $issuance->customer_id,
                'cuscode' => optional($issuance->customer)->cuscode,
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
                'created_at' => $issuance->created_at,
                'updated_at' => $issuance->updated_at,
                'Details' => $details,
            ];
        })->filter(function ($issuance) {
            return !empty($issuance['Details']);
        })->values();

        return Inertia::render('WMS/outbound/issuance-pick-confirm/index', [
            'issuances' => $issuances,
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

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('WMS/outbound/issuance-pick-confirm/Manage');
    }

    /**
     * Store a newly created resource in storage.
     */
public function store(Request $request)
{
    $request->validate([
        'items' => 'required|array',
        'issuanceno' => 'required|string',
    ]);

    DB::beginTransaction();
    try {
        $warehouseId = $request->user()->warehouse_id;
        $userName = $request->user()->name;

        $location = WmLocation::where('warehouse_id', $warehouseId)
            ->where('locationtype', 'SHIPPING')
            ->first();

        if (!$location) {
            return response()->json(['message' => 'Shipping location not found.'], 404);
        }
        $locationId = $location->id;

        foreach ($request->items as $item) {
            $movementId = $item['id'];

            $movement = WmMovement::where('id', $movementId)
                ->where('warehouse_id', $warehouseId)
                ->first();

            if ($movement) {
                $inventory = WmInventory::find($movement->inventory_id);
                $issuanceDetail = WmIssuanceDetail::find($movement->issuancedetail_id);
                $itemMaster = WmItemmaster::find($item['itemmaster_id']);

                if ($inventory && $issuanceDetail && $itemMaster) {
                    // Get dynamic conversion settings from Item Master
                    $handlingUOM = $itemMaster->handlingunit ?? null;
                    $eachUOM = $itemMaster->eachuom ?? null;
                    $conversionRate = $itemMaster->eachqtyperhandlingunit ?? null;

                    $moveQty = $movement->moveqty;
                    $moveUOM = $item['qtyuom'] ?? $inventory->quantityuom;

                    // Check if conversion is needed
                    $needsConversion = ($handlingUOM && $eachUOM && $conversionRate && $handlingUOM !== $eachUOM);

                    if ($needsConversion && $moveUOM === $eachUOM) {
                        // Allocating in EACH UOM (e.g., PCS)

                        // SIMPLIFIED LOGIC:
                        // For 12 PCS with conversionRate 12: remainder = 0 → NO PCS row needed
                        // For 13 PCS with conversionRate 12: remainder = 11 → Create PCS row with 11 PCS (2 BOX = 24 PCS, use 13, left 11)
                        // For 11 PCS with conversionRate 12: remainder = 1 → Create PCS row with 1 PCS (1 BOX = 12 PCS, use 11, left 1)

                        $fullHandlingUnitsToUse = ceil($moveQty / $conversionRate); // Round up
                        $remainderEachUnits = ($fullHandlingUnitsToUse * $conversionRate) - $moveQty; // Calculate actual leftover PCS after order

                        $currentHandlingQty = $inventory->quantity;

                        \Log::info('Allocation Calculation', [
                            'moveQty' => $moveQty,
                            'conversionRate' => $conversionRate,
                            'remainderEachUnits' => $remainderEachUnits,
                            'fullHandlingUnitsToUse' => $fullHandlingUnitsToUse,
                            'currentHandlingQty' => $currentHandlingQty
                        ]);

                        // DEDUCT HANDLING UNITS FROM MAIN INVENTORY
                        if ($fullHandlingUnitsToUse > 0) {
                            $newHandlingQty = $currentHandlingQty - $fullHandlingUnitsToUse;

                            if ($newHandlingQty > 0) {
                                // Update existing handling unit inventory (BOX)
                                $inventory->update([
                                    'quantity' => $newHandlingQty,
                                    'quantityuom' => $handlingUOM,
                                    'lastmovement_id' => $movement->id,
                                ]);
                                \Log::info('Updated BOX inventory', [
                                    'old_quantity' => $currentHandlingQty,
                                    'deducted' => $fullHandlingUnitsToUse,
                                    'new_quantity' => $newHandlingQty
                                ]);
                            } else {
                                // Delete if no handling units left
                                $inventory->delete();
                                \Log::info('Deleted BOX inventory', [
                                    'old_quantity' => $currentHandlingQty,
                                    'deducted' => $fullHandlingUnitsToUse
                                ]);
                            }
                        }

                        // ONLY CREATE SHIPPING INVENTORY FOR REMAINDER (NOT EXACT BOX MULTIPLE)
                        // For exact multiples (12 PCS = 1 BOX): NO shipping row needed
                        // For non-multiples: Create SHIPPING row with REMAINDER only
                        // Order 12 PCS (remainder 0) → NO row created ✅
                        // Order 11 PCS (remainder 1) → SHIPPING row with 1 PCS ✅
                        // Order 13 PCS (remainder 11) → SHIPPING row with 11 PCS ✅
                        if ($remainderEachUnits > 0) {
                            $newLabel = WmLabel::create([
                                'warehouse_id' => $warehouseId,
                                'lastmovement_id' => $movement->id,
                                'labelno' => $request->issuanceno,
                                'referenceno' => $request->issuanceno,
                                'labeltype' => 'SI',
                                'remarks' => 'Auto created',
                                'islock' => 0,
                                'isvirtual' => 1,
                                'printcount' => 0,
                                'issysdefault' => 1,
                                'printerId' => 0,
                                'createdby' => $userName,
                                'created_at' => now(),
                            ]);

                            WmInventory::create([
                                'warehouse_id' => $warehouseId,
                                'location_id' => $locationId, // SHIPPING location
                                'label_id' => $newLabel->id,
                                'receiptdetail_id' => 0,
                                'issuancedetail_id' => $movement->issuancedetail_id,
                                'itemmaster_id' => $item['itemmaster_id'],
                                'lastmovement_id' => $movement->id,
                                'quantity' => $remainderEachUnits,
                                'quantityuom' => $eachUOM,
                                'prioritydate' => $item['expirydate'] ?? $inventory->expirydate,
                                'expirydate' => $item['expirydate'] ?? $inventory->expirydate,
                                'manufacturingdate' => $item['manufacturingdate'] ?? $inventory->manufacturingdate,
                                'lotnum' => $item['lotnum'] ?? $inventory->lotnum,
                                'recordsource' => '0',
                                'status' => 'G', // G for Goods in shipping
                                'quantityposted' => 0,
                                'createdby' => $userName,
                                'created_at' => now(),
                            ]);

                            \Log::info('Created SHIPPING inventory with remainder only', [
                                'quantity' => $remainderEachUnits,
                                'uom' => $eachUOM,
                                'location_id' => $locationId
                            ]);
                        } else {
                            \Log::info('Exact BOX multiple - SKIPPING SHIPPING inventory creation', [
                                'moveQty' => $moveQty,
                                'conversionRate' => $conversionRate,
                                'remainderEachUnits' => $remainderEachUnits,
                                'reason' => 'Order exactly matches BOX quantity, no remainder to ship'
                            ]);
                        }

                        // Create movement history
                        WmMovementHistory::create([
                            'movement_id' => $movement->id,
                            'warehouse_id' => $warehouseId,
                            'inventory_id' => $movement->inventory_id,
                            'issuancedetail_id' => $movement->issuancedetail_id,
                            'picklist_id' => $item['picklist_id'] ?? null,
                            'itemmaster_id' => $item['itemmaster_id'],
                            'locationfrom_id' => $inventory->location_id,
                            'locationto_id' => $movement->locationto_id,
                            'labelfrom_id' => $inventory->label_id,
                            'labelto_id' => $newLabel->id,
                            'labelnofrom' => $item['labelno'] ?? null,
                            'movementcode' => 'SI',
                            'moveqty' => $moveQty,
                            'moveuom' => $eachUOM,
                            'moveqtyconfirmed' => $moveQty,
                            'moveuomconfirmed' => $eachUOM,
                            'lotnum' => $item['lotnum'] ?? $inventory->lotnum,
                            'lotnumconfirmed' => $item['lotnum'] ?? $inventory->lotnum,
                            'expirydate' => $item['expirydate'] ?? $inventory->expirydate,
                            'manufacturingdate' => $item['manufacturingdate'] ?? $inventory->manufacturingdate,
                            'moveupdatetime' => now(),
                            'movedowndatetime' => now(),
                            'movedby' => $userName,
                            'inventorystatus' => $item['status'] ?? 'C',
                            'status' => 'C',
                            'processingtype' => $movement->processingtype . '-PC',
                            'movementcreatedate' => now(),
                            'movementcreatedby' => $userName,
                            'createdby' => $userName,
                            'created_at' => now(),
                            'handling_uom' => $handlingUOM,
                            'each_uom' => $eachUOM,
                            'conversion_rate' => $conversionRate,
                        ]);

                    } else {
                        // NO CONVERSION NEEDED - Original logic
                        $newLabel = WmLabel::create([
                            'warehouse_id' => $warehouseId,
                            'lastmovement_id' => $movement->id,
                            'labelno' => $request->issuanceno,
                            'referenceno' => $request->issuanceno,
                            'labeltype' => 'SI',
                            'remarks' => 'Auto created',
                            'islock' => 0,
                            'isvirtual' => 1,
                            'printcount' => 0,
                            'issysdefault' => 1,
                            'printerId' => 0,
                            'createdby' => $userName,
                            'created_at' => now(),
                        ]);

                        if ($inventory->quantity != $movement->moveqty) {
                            $newQuantity = $inventory->quantity - $movement->moveqty;

                            WmInventory::create([
                                'warehouse_id' => $warehouseId,
                                'location_id' => $locationId,
                                'label_id' => $newLabel->id,
                                'receiptdetail_id' => 0,
                                'issuancedetail_id' => $movement->issuancedetail_id,
                                'itemmaster_id' => $item['itemmaster_id'],
                                'lastmovement_id' => $movement->id,
                                'quantity' => $movement->moveqty,
                                'quantityuom' => $item['qtyuom'],
                                'prioritydate' => $item['expirydate'],
                                'expirydate' => $item['expirydate'],
                                'manufacturingdate' => $item['manufacturingdate'],
                                'lotnum' => $item['lotnum'],
                                'recordsource' => '0',
                                'status' => 'G',
                                'quantityposted' => 0,
                                'createdby' => $userName,
                                'created_at' => now(),
                            ]);

                            $inventory->update([
                                'quantity' => $newQuantity,
                                'lastmovement_id' => $movement->id,
                            ]);
                        } else {
                            $inventory->update([
                                'issuancedetail_id' => $movement->issuancedetail_id,
                                'lastmovement_id' => $movement->id,
                                'label_id' => $newLabel->id,
                                'quantity' => $movement->moveqty,
                                'location_id' => $locationId,
                            ]);
                        }

                        WmMovementHistory::create([
                            'movement_id' => $movement->id,
                            'warehouse_id' => $warehouseId,
                            'inventory_id' => $movement->inventory_id,
                            'issuancedetail_id' => $movement->issuancedetail_id,
                            'picklist_id' => $item['picklist_id'] ?? null,
                            'itemmaster_id' => $item['itemmaster_id'],
                            'locationfrom_id' => $inventory->location_id,
                            'locationto_id' => $movement->locationto_id,
                            'labelfrom_id' => $inventory->label_id,
                            'labelto_id' => $newLabel->id,
                            'labelnofrom' => $item['labelno'] ?? null,
                            'movementcode' => 'SI',
                            'moveqty' => $movement->moveqty,
                            'moveuom' => $item['qtyuom'],
                            'moveqtyconfirmed' => $movement->moveqty,
                            'lotnum' => $item['lotnum'],
                            'lotnumconfirmed' => $item['lotnum'],
                            'expirydate' => $item['expirydate'],
                            'manufacturingdate' => $item['manufacturingdate'],
                            'moveupdatetime' => now(),
                            'movedowndatetime' => now(),
                            'movedby' => $userName,
                            'inventorystatus' => $item['status'] ?? 'C',
                            'status' => 'C',
                            'processingtype' => $movement->processingtype . '-PC',
                            'movementcreatedate' => now(),
                            'movementcreatedby' => $userName,
                            'createdby' => $userName,
                            'created_at' => now(),
                        ]);
                    }

                    // Update picklist status
                    if (!empty($item['picklist_id'])) {
                        WmPicklist::where('id', $item['picklist_id'])
                            ->update([
                                'status' => 'C',
                                'updatedby' => $userName,
                                'updated_at' => now(),
                            ]);
                    }

                    // Delete the original movement record
                    $movement->delete();
                }
            }
        }

        DB::commit();

        Audit::create([
            'user_type' => get_class(request()->user()),
            'user_id' => Auth::id(),
            'event' => 'create',
            'auditable_type' => WmMovementHistory::class,
            'auditable_id' => null,
            'old_values' => null,
            'new_values' => [
                'items_confirmed' => count($request->items),
                'issuanceno' => $request->issuanceno
            ],
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return redirect()->route('wms.outbound.issuance-pick-confirm.index')
            ->with('success', 'Items have been successfully confirmed.');

    } catch (\Exception $e) {
        DB::rollBack();
        \Log::error('Issuance pick confirm error: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString(),
            'request' => $request->all()
        ]);

        return redirect()->route('wms.outbound.issuance-pick-confirm.index')
            ->with('error', 'An error occurred: ' . $e->getMessage());
    }
}

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        // $data = IssuancePickConfirm::with(['picklist', 'item', 'location', 'picker'])
        //     ->where('id', $id)
        //     ->first();

        return response()->json([], 200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        // $pickConfirm = IssuancePickConfirm::findOrFail($id);

        return Inertia::render('WMS/outbound/issuance-pick-confirm/Manage', [
            'pickConfirm' => []
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'picklist_id' => 'required|integer',
            'item_id' => 'required|integer',
            'picked_quantity' => 'required|numeric|min:0',
            'location_id' => 'required|integer',
            'batch_number' => 'nullable|string|max:50',
            'picked_by' => 'required|integer',
            'picked_at' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        // $pickConfirm = IssuancePickConfirm::findOrFail($id);
        // $pickConfirm->update($request->all());

        return redirect()->route('wms.issuance-pick-confirm.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        // $pickConfirm = IssuancePickConfirm::findOrFail($id);
        // $pickConfirm->delete();

        return redirect()->route('wms.issuance-pick-confirm.index');
    }

    /**
     * Confirm picked items in bulk
     */
    public function bulkConfirm(Request $request)
    {
        $request->validate([
            'picklist_id' => 'required|integer',
            'items' => 'required|array',
            'items.*.item_id' => 'required|integer',
            'items.*.picked_quantity' => 'required|numeric|min:0',
            'items.*.location_id' => 'required|integer',
        ]);

        // Bulk confirm logic here
        // Process multiple pick confirmations at once

        return response()->json(['message' => 'Items confirmed successfully']);
    }

    /**
     * Get pending picks for confirmation
     */
    public function getPendingPicks()
    {
        // $pendingPicks = IssuancePicklist::where('status', 'IN_PROGRESS')
        //     ->with(['items'])
        //     ->get();

        return response()->json([]);
    }
}
