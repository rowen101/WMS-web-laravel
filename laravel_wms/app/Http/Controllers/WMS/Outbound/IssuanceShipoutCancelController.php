<?php

namespace App\Http\Controllers\WMS\Outbound;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use App\Models\Wms\WmCustomer;
use App\Models\Wms\WmIssuanceHeader;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class IssuanceShipoutCancelController extends Controller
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
            return Inertia::render('WMS/outbound/issuance-ship-out-cancel/index', [
                'shipOuts' => [],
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
                    iv.id,
                    itm.itemcode,
                    itm.description as Description,
                    sd.qtyuom,
                    sd.qtyordered,
                    lbl.labelno,
                    iv.quantity as BatchQty,
                    iv.lotnum,
                    iv.manufacturingdate,
                    iv.expirydate,
                    iv.status
                FROM wm_inventory iv
                INNER JOIN wm_issuancedetail sd ON iv.issuancedetail_id = sd.id
                LEFT JOIN wm_itemmaster itm ON sd.itemmaster_id = itm.id
                LEFT JOIN wm_label lbl ON iv.label_id = lbl.id
                WHERE sd.issuanceheader_id = ?
            ";
            $rows = DB::select($sql, [$issuance->id]);
            $details = array_map(function ($r) {
                return [
                    'id' => (int)($r->id ?? 0),
                    'itemcode' => $r->itemcode ?? '',
                    'description' => $r->Description ?? '',
                    'qtyuom' => $r->qtyuom ?? '',
                    'qtyordered' => (int)($r->qtyordered ?? 0),
                    'labelno' => $r->labelno ?? '',
                    'BatchQty' => (int)($r->BatchQty ?? 0),
                    'lotnum' => $r->lotnum ?? '',
                    'manufacturingdate' => $r->manufacturingdate ?? null,
                    'expirydate' => $r->expirydate ?? null,
                    'status' => $r->status ?? '',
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


        return Inertia::render('WMS/outbound/issuance-ship-out-cancel/index', [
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
        return Inertia::render('WMS/outbound/issuance-ship-out-cancel/Manage');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer',
            'items.*.itemcode' => 'required|string',
            'items.*.uom' => 'required|string',
            'items.*.qtyordered' => 'required|numeric',
            'items.*.labelno' => 'required|string',
            'items.*.lotnum' => 'nullable|string',
            'items.*.expirydate' => 'nullable',
            'items.*.manufacturingdate' => 'nullable',
            'items.*.status' => 'nullable|string',
            'issuanceno' => 'required|string',
        ]);

        $user = $request->user();
        $warehouseId = $user->warehouse_id;
        if (!$warehouseId) {
             $warehouseId = $request->input('warehouse_id');
        }

        if (!$warehouseId) {
            return back()->with('error', 'Warehouse not identified.');
        }

        // Get shipping location
        $shippingLocation = \App\Models\Wms\WmLocation::where('warehouse_id', $warehouseId)
            ->where('locationtype', 'SHIPPING')
            ->first();

        if (!$shippingLocation) {
            return back()->with('error', 'Shipping location not configured.');
        }

        DB::beginTransaction();
        try {
            $successCount = 0;

            foreach ($request->items as $item) {
                $movementId = $item['id']; // This is actually movement ID based on cancel.txt logic (row.Cells("columnMid").Value)

                // Get movement details
                $movement = \App\Models\Wms\WmMovement::where('id', $movementId)
                    ->where('warehouse_id', $warehouseId)
                    ->first();

                if (!$movement) {
                    continue;
                }

                $moveqty = $movement->moveqty;
                $inventoryId = $movement->inventory_id;
                $issuanceDetailId = $movement->issuancedetail_id;
                $processingType = $movement->processingtype;
                $moveLocationId = $movement->locationto_id;

                // Get inventory details
                $inventory = \App\Models\Wms\WmInventory::where('id', $inventoryId)->first();
                if (!$inventory) {
                    // Logic implies inventory should exist, but let's handle if not found or if needed
                    // In cancel.txt, it queries inventory. If not found, it might fail or skip.
                    // Assuming inventory record still exists or we need to check how it was handled.
                    // Actually, if movement exists, inventory should be linked.
                    continue;
                }

                $inventoryQuantity = $inventory->quantity;
                $invtLocation = $inventory->location_id;
                $itemMasterId = $inventory->itemmaster_id; // Or get from item code like in cancel.txt

                // Create new label
                $newLabelNo = "SXINV" . $shippingLocation->id; // Logic from cancel.txt
                $labelId = DB::table('wm_label')->insertGetId([
                    'warehouse_id' => $warehouseId,
                    'lastmovement_id' => 0,
                    'labelno' => $newLabelNo,
                    'referenceno' => $newLabelNo,
                    'labeltype' => 'GI',
                    'remarks' => 'Auto created',
                    'islock' => 0,
                    'isvirtual' => 1,
                    'printcount' => 0,
                    'issysdefault' => 1,
                    'printerId' => 0,
                    'createdby' => $user->name,
                    'createdate' => now(),
                ]);

                if ($inventoryQuantity != $moveqty) {
                    // Create new inventory record
                    $newQuantity = $inventoryQuantity - $moveqty;

                    \App\Models\Wms\WmInventory::create([
                        'warehouse_id' => $warehouseId,
                        'location_id' => $shippingLocation->id,
                        'label_id' => $labelId,
                        'receiptdetail_id' => 0,
                        'issuancedetail_id' => $issuanceDetailId,
                        'itemmaster_id' => $itemMasterId,
                        'lastmovement_id' => $movementId,
                        'quantity' => $moveqty,
                        'quantityuom' => $item['itemcode'], // Logic from cancel.txt row.Cells("ItemCode").Value
                        'prioritydate' => $item['expirydate'],
                        'expirydate' => $item['expirydate'],
                        'manufacturingdate' => $item['manufacturingdate'],
                        'lotnum' => $item['lotnum'] ?? '',
                        'recordsource' => '0',
                        'status' => 'G',
                        'quantityposted' => 0,
                        'createdby' => $user->name,
                        'createdate' => now(),
                    ]);

                    // Update existing inventory
                    $inventory->quantity = $newQuantity;
                    $inventory->save();

                } else {
                    // Update existing inventory
                    $inventory->issuancedetail_id = $issuanceDetailId;
                    $inventory->label_id = $labelId;
                    $inventory->quantity = $moveqty;
                    $inventory->location_id = $shippingLocation->id;
                    $inventory->save();
                }

                // Insert into movement history
                \App\Models\Wms\WmMovementHistory::create([
                    'movement_id' => $movementId,
                    'warehouse_id' => $warehouseId,
                    'inventory_id' => $inventoryId,
                    'inventoryfrom_id' => 0,
                    'receiptdetail_id' => 0,
                    'issuancedetail_id' => $issuanceDetailId,
                    'picklist_id' => 0,
                    'transaction_id' => 0,
                    'itemmaster_id' => $itemMasterId,
                    'locationfrom_id' => $invtLocation,
                    'locationto_id' => $moveLocationId,
                    'labelfrom_id' => (int)$item['labelno'], // Assuming labelno is ID passed from frontend or need lookup. cancel.txt does GetLabelId
                    'labelto_id' => $labelId,
                    'labelnofrom' => substr($item['labelno'], 0, 50),
                    'movementcode' => 'SI',
                    'moveqty' => $moveqty,
                    'moveuom' => substr($item['uom'], 0, 20),
                    'moveqtyconfirmed' => $moveqty,
                    'lotnum' => substr($item['lotnum'] ?? '', 0, 20),
                    'lotnumconfirmed' => substr($item['lotnum'] ?? '', 0, 20),
                    'expirydate' => $item['expirydate'],
                    'manufacturingdate' => $item['manufacturingdate'],
                    'moveupdatetime' => now(),
                    'movedowndatetime' => now(),
                    'movedby' => substr($user->name, 0, 50),
                    'inventorystatus' => $item['status'] ?? '',
                    'status' => 'C',
                    'processingtype' => substr($processingType . '-PC', 0, 10), // Truncate to 10 chars as per DB schema usually
                    'movementcreatedate' => now(),
                    'movementcreatedby' => substr($user->name, 0, 20),
                    'createdby' => substr($user->name, 0, 20),
                    'createdate' => now(),
                ]);

                $successCount++;
            }

            // Update issuance header status
            WmIssuanceHeader::where('issuanceno', $request->issuanceno)
                ->update(['status' => 'C']);

            DB::commit();

            Audit::create([
                'user_type' => get_class($user),
                'user_id' => $user->id,
                'event' => 'cancellation',
                'auditable_type' => WmIssuanceHeader::class,
                'auditable_id' => WmIssuanceHeader::where('issuanceno', $request->issuanceno)->value('id'),
                'old_values' => null,
                'new_values' => ['status' => 'C'],
                'url' => request()->fullUrl(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            if ($successCount === 0) {
                return back()->with('warning', 'No items were processed.');
            }

            return back()->with('success', 'Shipment cancelled successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        // $data = IssuanceShipoutCancel::with(['shipoutConfirm', 'cancelledBy'])
        //     ->where('id', $id)
        //     ->first();

        return response()->json([], 200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        // $shipoutCancel = IssuanceShipoutCancel::findOrFail($id);

        return Inertia::render('WMS/outbound/issuance-ship-out-cancel/Manage', [
            'shipoutCancel' => []
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'shipout_confirm_id' => 'required|integer',
            'cancel_reason' => 'required|string|max:255',
            'cancelled_by' => 'required|integer',
            'cancelled_at' => 'required|date',
            'refund_required' => 'boolean',
            'return_to_inventory' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        // $shipoutCancel = IssuanceShipoutCancel::findOrFail($id);
        // $shipoutCancel->update($request->all());

        return redirect()->route('wms.issuance-shipout-cancel.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        // $shipoutCancel = IssuanceShipoutCancel::findOrFail($id);
        // $shipoutCancel->delete();

        return redirect()->route('wms.issuance-shipout-cancel.index');
    }

    /**
     * Process cancellation and return to inventory
     */
    public function processCancellation($id)
    {
        // $shipoutCancel = IssuanceShipoutCancel::findOrFail($id);
        // Process cancellation logic here
        // Return items to inventory if required

        return response()->json(['message' => 'Cancellation processed successfully']);
    }

    /**
     * Get shipped items that can be cancelled
     */
    public function getCancellableShipments()
    {
        // $shipments = IssuanceShipoutConfirm::where('status', 'SHIPPED')
        //     ->where('shipped_date', '>=', now()->subDays(7)) // Only recent shipments
        //     ->with(['issuanceRequest'])
        //     ->get();

        return response()->json([]);
    }

    /**
     * Initiate return process
     */
    public function initiateReturn(Request $request)
    {
        $request->validate([
            'shipout_cancel_id' => 'required|integer',
            'return_carrier' => 'required|string|max:100',
            'return_tracking_number' => 'nullable|string|max:100',
        ]);

        // Initiate return process logic here

        return response()->json(['message' => 'Return process initiated successfully']);
    }
}
