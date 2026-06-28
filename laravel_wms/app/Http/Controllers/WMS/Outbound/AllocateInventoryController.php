<?php

namespace App\Http\Controllers\WMS\Outbound;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Models\Wms\WmCustomer;
use App\Models\Wms\WmWarehouse;
use App\Models\Wms\WmItemmaster;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use App\Models\Wms\WmIssuanceHeader;

class AllocateInventoryController extends Controller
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
            $details = DB::table('view_wm_issuancedetail as v')
                ->leftJoin('wm_issuancedetail as d', 'd.id', '=', 'v.id')
                 ->leftJoin('wm_itemmaster as im', 'im.id', '=', 'v.itemmaster_id')
                ->where('v.issuanceheader_id', $issuance->id)
                ->orderByDesc('v.id')
                ->select([
                    'v.id',
                    'v.issuanceheader_id',
                    'v.linnum',
                    'v.itemmaster_id',
                    'v.lotnumrequired',
                    'v.ItemCode',
                    'v.description',
                    'v.qtyuom',
                    'v.qtyordered',
                    'v.qtyallocated',
                    'v.qtypicked',
                    'v.qtyserved',
                    DB::raw('d.total_unitweight as total_unitweight'),
                    'im.eachuom as eachuom',
                    'im.handlingunit as handlingunit',
                ])
                ->get()
                ->map(function ($detail) {
                    $qtyOrdered = (float) ($detail->qtyordered ?? 0);
                    $qtyAllocated = (float) ($detail->qtyallocated ?? 0);

                    return [
                        'id' => $detail->id,
                        'issuanceheader_id' => $detail->issuanceheader_id,
                        'linnum' => $detail->linnum,
                        'itemmaster_id' => $detail->itemmaster_id,
                        'lotnumrequired' => $detail->lotnumrequired || '',
                        'itemcode' => $detail->ItemCode ?? '',
                        'description' => $detail->description,
                        'qtyuom' => $detail->qtyuom,
                        'qtyordered' => $qtyOrdered,
                        'qtyallocated' => $qtyAllocated,
                        'qtypicked' => (float) ($detail->qtypicked ?? 0),
                        'qtyserved' => (float) ($detail->qtyserved ?? 0),
                        'qtybalance' => $qtyOrdered - $qtyAllocated,
                        'total_unitweight' => (float) ($detail->total_unitweight ?? 0),
                         'eachuom' => $detail->eachuom ?? $detail->qtyuom ?? 'PCS',
                        'handlingunit' => $detail->handlingunit ?? $detail->qtyuom ?? 'BOX',
                        'conversion_rate' => (float) ($detail->conversion_rate ?? 12),
                    ];
                })
                ->toArray();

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
                'total_unitweight' => $issuance->total_unitweight,
                'recordsource' => $issuance->recordsource,
                'createdby' => $issuance->createdby,
                'UpdatedBy' => $issuance->updatedby,
                'createdate' => $issuance->created_at,
                'updated_at' => $issuance->updated_at,
                'Details' => $details,
            ];
        });

        return Inertia::render('WMS/outbound/allowcat-inv/index', [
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
        return Inertia::render('WMS/outbound/allowcat-inv/Manage');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'issuance_request_id' => 'required|integer',
            'item_id' => 'required|integer',
            'location_id' => 'required|integer',
            'allocated_quantity' => 'required|numeric|min:0.01',
            'batch_number' => 'nullable|string|max:50',
            'expiry_date' => 'nullable|date',
        ]);


        return redirect()->route('wms.allocate-inventory.index');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        // $data = InventoryAllocation::with(['issuanceRequest', 'item', 'location'])
        //     ->where('id', $id)
        //     ->first();

        return response()->json([], 200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        // $allocation = InventoryAllocation::findOrFail($id);

        return Inertia::render('WMS/outbound/allowcat-inv/Manage', [
            'allocation' => [] // Will be populated with actual data
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'issuance_request_id' => 'required|integer',
            'item_id' => 'required|integer',
            'location_id' => 'required|integer',
            'allocated_quantity' => 'required|numeric|min:0.01',
            'batch_number' => 'nullable|string|max:50',
            'expiry_date' => 'nullable|date',
        ]);

        // $allocation = InventoryAllocation::findOrFail($id);
        // $allocation->update($request->all());

        return redirect()->route('wms.allocate-inventory.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        // $allocation = InventoryAllocation::findOrFail($id);
        // $allocation->delete();

        return redirect()->route('wms.allocate-inventory.index');
    }

public function getAvailableInventory(Request $request)
{
    $request->validate([
        'warehouse_id' => 'nullable|integer',
        'itemcode' => 'required|string',
        'uom' => 'required|string',
        'lotnum' => 'nullable',
        'allow_salvage' => 'nullable|boolean',
        'include_all_uom' => 'nullable|boolean', // New parameter for UOM conversion
    ]);

    $warehouseId = $request->input('warehouse_id') ?: $request->user()->warehouse_id;
    $itemcode = $request->input('itemcode');
    $uom = $request->input('uom');
    $lotnum = $request->input('lotnum');
    $allowSalvage = $request->boolean('allow_salvage');
    $includeAllUOM = $request->boolean('include_all_uom'); // Get the toggle state

    if (!$warehouseId) {
        return response()->json([
            'success' => false,
            'message' => 'Warehouse is required.',
            'data' => [],
        ], 422);
    }

    // Get item master to understand conversion rate
    $itemMaster = DB::table('wm_itemmaster')
        ->where('itemcode', $itemcode)
        ->first();

    $handlingUOM = $itemMaster->handlingunit ?? '-';
    $eachUOM = $itemMaster->eachuom ?? '-';
    $conversionRate = $itemMaster->each_qty_per_handling ?? 12;

    // Build the query
    $baseQuery = "
SELECT
    inv.inventory_id as id,
    inv.locationtype,
    inv.rdescription,
    inv.loccode,
    inv.label_id,
    inv.labelno,
    inv.quantity,
    inv.lotnum,
    inv.expirydate,
    inv.total_unitweight,
    inv.quantityuom,
    CAST(inv.quantity AS UNSIGNED) AS quantityposted,
    inv.freshness,
    inv.manufacturingdate,
    itm.eachuom
FROM
    view_wm_inventoryrecord inv
LEFT JOIN
    wm_itemmaster itm ON inv.itemmaster_id = itm.id
WHERE
    inv.itemcode = :itemcode
    AND inv.warehouse_id = :warehouse_id
    AND inv.locationtype NOT IN ('RESTRICTED','SHIPPING','DAMAGED','RESTRICTED')
    AND NOT EXISTS (
        SELECT 1
        FROM wm_movement mh
        WHERE mh.inventory_id = inv.inventory_id
        AND mh.movementcode = 'SI'
    )";

    // UOM filtering logic
    if (!$includeAllUOM) {
        // Original behavior: only show inventory with matching UOM
        $baseQuery .= "
    AND inv.quantityuom = :uom";
    }
    // If includeAllUOM is true, show both BOX and PAC (no UOM filter)

    if (!empty($lotnum)) {
        $baseQuery .= "
    AND inv.lotnum = :lotnum";
    }

    if (!$allowSalvage) {
        $baseQuery .= "
    AND (
        CASE
            WHEN inv.expirydate > inv.manufacturingdate THEN
                ROUND(
                    (DATEDIFF(inv.expirydate, CURDATE()) /
                    DATEDIFF(inv.expirydate, inv.manufacturingdate)) * 100,
                    2
                )
            ELSE 0
        END
    ) >= 0";
    }

    $baseQuery .= "
ORDER BY
    CASE
        WHEN itm.batchfindstrategy = 'FIFO' THEN inv.manufacturingdate
        WHEN itm.batchfindstrategy = 'FEFO' THEN inv.expirydate
        ELSE inv.inventory_id
    END";

    $bindings = [
        'warehouse_id' => $warehouseId,
        'itemcode' => $itemcode,
    ];

    if (!$includeAllUOM) {
        $bindings['uom'] = $uom;
    }

    if (!empty($lotnum)) {
        $bindings['lotnum'] = $lotnum;
    }

    try {
        $rows = collect(DB::select($baseQuery, $bindings))->map(function ($row) use ($conversionRate, $handlingUOM, $eachUOM) {
            $quantityPosted = (int) ($row->quantityposted ?? 0);
            $availableQty = $quantityPosted; // Adjust if you have allocated tracking

            return [
                'id' => $row->id,
                'locationtype' => $row->locationtype,
                'loccode' => $row->loccode,
                'label_id' => $row->label_id ?? null,
                'quantity' => $row->quantity,
                'labelno' => $row->labelno,
                'lotnum' => $row->lotnum,
                'expirydate' => $row->expirydate,
                'rdescription' => $row->rdescription ?? null,
                'quantityuom' => $row->quantityuom,
                'total_unitweight' => $row->total_unitweight,
                'quantityposted' => $quantityPosted,
                'freshness' => (float) ($row->freshness ?? 0),
                'availableqty' => $availableQty,
                'manufacturingdate' => $row->manufacturingdate,
                // Include conversion metadata for frontend
                '_conversion_rate' => $conversionRate,
                'handlingunit' => $handlingUOM,
                'eachuom' => $eachUOM,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $rows,
            'meta' => [
                'handlingunit' => $handlingUOM,
                'eachuom' => $eachUOM,
                'conversion_rate' => $conversionRate,
                'include_all_uom' => $includeAllUOM,
            ]
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage(),
            'data' => [],
        ], 500);
    }
}
    public function SystemAllocationRequest(Request $request)
    {
        $request->validate([
            'issuanceDetailIds' => 'required|array',
            'issuanceDetailIds.*' => 'integer',
            'warehouseId' => 'required|integer',
            'userId' => 'required|integer',
        ]);

        DB::beginTransaction();

        try {
            foreach ($request->issuanceDetailIds as $issuanceDetailId) {
                DB::statement(
                    'EXEC sp_AutoAllocateIssuanceDetail
                    @issuanceDetailId = ?,
                    @warehouseId = ?,
                    @userId = ?',
                    [
                        $issuanceDetailId,
                        $request->warehouseId,
                        $request->userId,
                    ]
                );
            }

            DB::commit();



            return redirect()->back()->with('success', 'System allocation completed successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Error during auto-allocation: ' . $e->getMessage());
        }
    }

    public function getOrderDetails($issuanceno)
    {
        try {
            $issuanceHeader = WmIssuanceHeader::where('issuanceno', $issuanceno)->firstOrFail();

            $details = DB::table('view_wm_issuancedetail as v')
                ->leftJoin('wm_issuancedetail as d', 'd.id', '=', 'v.id')
                ->where('v.issuanceheader_id', $issuanceHeader->id)
                ->orderBy('v.linnum')
                ->select([
                    'v.id',
                    'v.issuanceheader_id',
                    'v.linnum',
                    'v.itemmaster_id',
                    'v.lotnumrequired',
                    'v.ItemCode',
                    'v.description',
                    'v.qtyuom',
                    'v.qtyordered',
                    'v.qtyallocated',
                    'v.qtypicked',
                    'v.qtyserved',
                    DB::raw('d.total_unitweight as total_unitweight'),
                ])
                ->get()
                ->map(function ($detail) {
                    $qtyOrdered = (float) ($detail->qtyordered ?? 0);
                    $qtyAllocated = (float) ($detail->qtyallocated ?? 0);
                    $qtyPicked = (float) ($detail->qtypicked ?? 0);
                    $qtyServed = (float) ($detail->qtyserved ?? 0);

                    return [
                        'id' => $detail->id,
                        'issuanceheader_id' => $detail->issuanceheader_id,
                        'linnum' => $detail->linnum,
                        'itemmaster_id' => $detail->itemmaster_id,
                        'lotnumrequired' => $detail->lotnumrequired || '',
                        'itemcode' => $detail->ItemCode ?? '',
                        'description' => $detail->description ?? '',
                        'qtyuom' => $detail->qtyuom ?? '',
                        'qtyordered' => $qtyOrdered,
                        'qtyallocated' => $qtyAllocated,
                        'qtypicked' => $qtyPicked,
                        'qtyserved' => $qtyServed,
                        'qtybalance' => max(0, $qtyOrdered - $qtyServed - max($qtyAllocated, $qtyPicked)),
                        'total_unitweight' => (float) ($detail->total_unitweight ?? 0),
                    ];
                });

            return response()->json([
                'success' => true,
                'issuance' => [
                    'issuanceno' => $issuanceHeader->issuanceno,
                    'details' => $details->values()->toArray()
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Issuance not found: ' . $e->getMessage()
            ], 404);
        }
    }
}
