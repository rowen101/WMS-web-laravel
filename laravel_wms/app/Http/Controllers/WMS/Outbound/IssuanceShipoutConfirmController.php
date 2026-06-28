<?php

namespace App\Http\Controllers\WMS\Outbound;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use App\Models\Wms\WmCustomer;
use App\Models\Wms\WmIssuanceDetail;
use App\Models\Wms\WmIssuanceHeader;
use App\Models\Wms\WmMovement;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class IssuanceShipoutConfirmController extends Controller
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
            return Inertia::render('WMS/outbound/issuance-ship-out-confirm/index', [
                'shipOuts' => [],
                'warehouses' => WmWarehouse::where('isactive', 1)
                    ->select('id', 'code', 'description', 'warehouse_type')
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
                    iv.status,
                    iv.total_unitweight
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
                    'total_unitweight' => (float)($r->total_unitweight ?? 0),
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

        return Inertia::render('WMS/outbound/issuance-ship-out-confirm/index', [
            'issuances' => $issuances,
            'warehouses' => WmWarehouse::where('isactive', 1)
                ->select('id', 'code', 'description', 'warehouse_type')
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
        return Inertia::render('WMS/outbound/issuance-ship-out-confirm/Manage');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer',
            'items.*.qtyordered' => 'required|numeric',
            'items.*.labelno' => 'required|string',
            'items.*.uom' => 'required|string',
            'items.*.lotnum' => 'nullable|string',
            'items.*.expirydate' => 'nullable',
            'items.*.manufacturingdate' => 'nullable',
            'items.*.status' => 'nullable|string',
        ]);

        $user = $request->user();
        // Fallback if user->warehouse_id is not set, though it should be handled by middleware/setup
        $warehouseId = $user->warehouse_id;
        if (!$warehouseId) {
             // Try to get from request if passed, or fail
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
            $issuanceHeaderIdsToCheck = [];
            $successCount = 0;

            foreach ($request->items as $item) {
                $inventoryId = $item['id'];

                $inventory = \App\Models\Wms\WmInventory::where('id', $inventoryId)
                    ->where('warehouse_id', $warehouseId)
                    ->lockForUpdate()
                    ->first();

                if (!$inventory) {
                    continue;
                }

                // Get Issuance Header ID for later check
                if ($inventory->issuancedetail_id) {
                    $issuanceDetail = WmIssuanceDetail::find($inventory->issuancedetail_id);
                    if ($issuanceDetail) {
                        $issuanceHeaderIdsToCheck[$issuanceDetail->issuanceheader_id] = true;

                        DB::update(
                            'UPDATE wm_issuancedetail SET qtyserved = COALESCE(qtyserved, 0) + ? WHERE issuanceheader_id = ? AND itemmaster_id = ?',
                            [
                                $item['qtyordered'],
                                $issuanceDetail->issuanceheader_id,
                                $inventory->itemmaster_id,
                            ]
                        );
                    }
                }

                // Insert into movement history
                \App\Models\Wms\WmMovementHistory::create([
                    'movement_id' => $inventory->lastmovement_id ?? 0,
                    'warehouse_id' => $warehouseId,
                    'inventory_id' => $inventory->id,
                    'inventoryfrom_id' => 0,
                    'receiptdetail_id' => 0,
                    'issuancedetail_id' => $inventory->issuancedetail_id ?? 0,
                    'picklist_id' => 0,
                    'transaction_id' => 0,
                    'itemmaster_id' => $inventory->itemmaster_id,
                    'locationfrom_id' => $inventory->location_id,
                    'locationto_id' => $inventory->location_id,
                    'labelfrom_id' => $inventory->label_id,
                    'labelto_id' => 0,
                    'labelnofrom' => substr($item['labelno'], 0, 50),
                    'labelnoto' => substr($item['labelno'], 0, 50),
                    'movementcode' => 'SC',
                    'moveqty' => $item['qtyordered'],
                    'moveuom' => substr($item['uom'], 0, 20),
                    'moveqtyconfirmed' => $item['qtyordered'],
                    'lotnum' => substr($item['lotnum'] ?? '', 0, 20),
                    'lotnumconfirmed' => substr($item['lotnum'] ?? '', 0, 20),
                    'expirydate' => $item['expirydate'],
                    'manufacturingdate' => $item['manufacturingdate'],
                    'moveupdatetime' => now(),
                    'movedowndatetime' => now(),
                    'movedby' => substr($user->name, 0, 50),
                    'inventorystatus' => $item['status'] ?? '',
                    'status' => 'C',
                    'processingtype' => 'WEB',
                    'movementcreatedate' => now(),
                    'movementcreatedby' => substr($user->name, 0, 20),
                    'createdby' => substr($user->name, 0, 20),
                    'created_at' => now(),
                ]);

                // Delete inventory
                $inventory->delete();
                $successCount++;
            }

            // Check if issuance headers should be closed
            foreach (array_keys($issuanceHeaderIdsToCheck) as $headerId) {
                // Check if any inventory remains for this issuance header
                $remainingCount = DB::table('wm_inventory')
                    ->join('wm_issuancedetail', 'wm_inventory.issuancedetail_id', '=', 'wm_issuancedetail.id')
                    ->where('wm_issuancedetail.issuanceheader_id', $headerId)
                    ->count();

               
            }

            DB::commit();

                Audit::create([
                    'user_type' => get_class($user),
                    'user_id' => $user->id,
                    'event' => 'create',
                    'auditable_type' => WmMovement::class,
                    'auditable_id' => null,
                    'old_values' => null,
                    'new_values' => ['processed_count' => $successCount],
                    'url' => request()->fullUrl(),
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]);

                // If no items were processed, return with a warning
                if ($successCount === 0) {
                    return back()->with('warning', 'No items were processed.');
                }

            if ($successCount === 0) {
                return back()->with('warning', 'No items were processed.');
            }

            return back()->with('success', 'Items successfully shipped out.');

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
        // $data = IssuanceShipoutConfirm::with(['issuanceRequest', 'shipper'])
        //     ->where('id', $id)
        //     ->first();

        return response()->json([], 200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        // $shipoutConfirm = IssuanceShipoutConfirm::findOrFail($id);

        return Inertia::render('WMS/outbound/issuance-ship-out-confirm/Manage', [
            'shipoutConfirm' => []
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'issuance_request_id' => 'required|integer',
            'shipment_number' => 'required|string|max:50',
            'carrier_name' => 'required|string|max:100',
            'tracking_number' => 'nullable|string|max:100',
            'shipped_date' => 'required|date',
            'shipped_by' => 'required|integer',
            'delivery_address' => 'required|string',
            'notes' => 'nullable|string',
        ]);

        // $shipoutConfirm = IssuanceShipoutConfirm::findOrFail($id);
        // $shipoutConfirm->update($request->all());

        return redirect()->route('wms.issuance-shipout-confirm.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        // $shipoutConfirm = IssuanceShipoutConfirm::findOrFail($id);
        // $shipoutConfirm->delete();

        return redirect()->route('wms.issuance-shipout-confirm.index');
    }

    /**
     * Generate shipping label
     */
    public function generateShippingLabel($id)
    {
        // $shipoutConfirm = IssuanceShipoutConfirm::findOrFail($id);
        // Generate shipping label logic here

        return response()->json(['message' => 'Shipping label generated successfully']);
    }

    /**
     * Track shipment
     */
    public function trackShipment($trackingNumber)
    {
        // Track shipment logic here
        // Integrate with carrier API

        return response()->json([
            'tracking_number' => $trackingNumber,
            'status' => 'IN_TRANSIT',
            'updates' => []
        ]);
    }

    /**
     * Get ready to ship items
     */
    public function getReadyToShip()
    {
        // $readyItems = IssuanceRequest::where('status', 'PICKED')
        //     ->with(['items'])
        //     ->get();

        return response()->json([]);
    }
}
