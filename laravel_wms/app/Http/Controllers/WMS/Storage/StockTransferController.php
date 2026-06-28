<?php

namespace App\Http\Controllers\WMS\Storage;

use App\Http\Controllers\Controller;
use App\Models\Wms\Views\ViewWmInventoryrecord;
use App\Models\Wms\Views\ViewWmMovementpending;
use App\Models\Wms\WmInventory;
use App\Models\Wms\WmLocation;
use App\Models\Wms\WmMovement;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class StockTransferController extends Controller
{
    public function index(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }

        $warehouses = WmWarehouse::where('isactive', 1)
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get();

        // If no search input, return empty inventory (strict "Retrieve" behavior)
        if (!$request->filled('search')) {
            return Inertia::render('WMS/storagemanagement/stock-transfer/index', [
                'inventory' => [],
                'warehouses' => $warehouses,
                'currentWarehouse' => $warehouseId,
                'filters' => $request->only(['search']),
            ]);
        }

        $search = $request->input('search');

        $query = ViewWmInventoryrecord::query()
            ->where('warehouse_id', $warehouseId);

        // Exclude records with pending Stock Transfer movements
        $query->whereNotExists(function ($q) {
            $q->select(DB::raw(1))
                ->from('view_wm_movementpending')
                ->whereColumn('view_wm_movementpending.inventory_id', 'view_wm_inventoryrecord.inventory_id')
                ->where('view_wm_movementpending.movementcode', 'ST');
        });

        // Strict Search: LabelNo , ItemCode and location
        $query->where(function ($q) use ($search) {
            $q->where('labelno', $search)
                ->orWhere('ItemCode', $search)
                ->orWhere('loccode', $search);
        });

        // Location type logic
        $query->where(function ($q) {
            $q->where(function ($sub) {
                $sub->where('locationtype', '!=', 'RECEIVING')
                    ->where('locationtype', '!=', 'DAMAGED');
            })->orWhere(function ($sub) {
                $sub->where('locationtype', 'SHIPPING')
                    ->where('labelno', 'LIKE', 'SXINV%');
            });
        });

        // Select and order
        $inventory = $query->orderBy('inventory_id')
            ->select([
                'inventory_id',
                'labelno',
                'ItemCode as itemcode',
                'description',
                'total_unitweight',
                'quantity',
                'lotnum',
                'quantityuom',
                'manufacturingdate',
                'expirydate',
                'status',
                'receiptno',
                'total_unitweight',
                'created_at',
                'createdby',
                'supname',
                'receiptdetail_id',
                'locationtype',
                'rdescription',
                'label_id',
                'loccode'
            ])
            ->get()
            ->map(function ($item) {
                // Format quantity as int/N0 if needed, or keep raw
                $item->quantity = (int) $item->quantity;
                return $item;
            });

        return Inertia::render('WMS/storagemanagement/stock-transfer/index', [
            'inventory' => $inventory,
            'warehouses' => $warehouses,
            'currentWarehouse' => $warehouseId,
            'filters' => $request->only(['search']),
        ]);
    }

    public function SearchAvailableLocations(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;
        $search = $request->input('search');
        $excludeLocation = $request->input('excludeLocation');

        $query = WmLocation::where('warehouse_id', $warehouseId)
            ->where('isactive', 1)
            ->whereNotIn('locationtype', ['RECEIVING', 'SHIPPING']);

        if ($excludeLocation) {
            $query->where('loccode', '!=', $excludeLocation);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('loccode', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        try {
            $locations = $query->withCount(['inventory', 'movementsTo'])
                ->get()
                ->map(function ($location) {
                    // Calculate AvailableBatchCapacity
                    // Note: This counts ALL movements to the location. Ensure this aligns with business logic regarding active/historical movements.
                    $location->AvailableBatchCapacity = $location->batchcapacity - $location->inventory_count - $location->movements_to_count;
                    return $location;
                })
                ->filter(function ($location) {
                    return $location->AvailableBatchCapacity > 0;
                })
                ->sortBy('loccode')
                ->values()
                ->map(function ($location) {
                    return [
                        'Id' => $location->id,
                        'LocCode' => $location->loccode,
                        'LocationType' => $location->locationtype,
                        'ABCCode' => $location->abccode,
                        'Description' => $location->description,
                        'AvailableBatchCapacity' => $location->AvailableBatchCapacity
                    ];
                });

            return response()->json($locations);
        } catch (\Exception $e) {
            // Log the exception here
            return response()->json(['message' => 'An error occurred while retrieving available locations.'], 500);
        }
    }
    public function searchTargetBatches(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;
        $search = $request->input('search');
        $itemCode = $request->input('itemCode');
        $quantityUom = $request->input('quantityUom');
        $excludeLabel = $request->input('excludeLabel');

        $query = ViewWmInventoryrecord::where('warehouse_id', $warehouseId);

        if ($excludeLabel) {
            $query->where('labelno', '!=', $excludeLabel);
        }

        if ($itemCode) {
            $query->where('ItemCode', $itemCode);
        }

        if ($quantityUom) {
            $query->where('quantityuom', $quantityUom);
        }

        // Exclude records present in wm_movement
        $query->whereNotExists(function ($q) {
            $q->select(DB::raw(1))
                ->from('wm_movement')
                ->whereRaw('wm_movement.inventory_id = view_wm_inventoryrecord.inventory_id');
        });

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('labelno', 'like', "%{$search}%")
                    ->orWhere('ItemCode', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        return response()->json($query->get());
    }


    public function getToConfirmItems(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

    $items = ViewWmMovementpending::where('warehouse_id', $warehouseId)
        ->where('movementcode', 'ST')
        ->select([
            DB::raw('movement_id as id'),
            'picklist_id',
            DB::raw("(SELECT inv.receiptdetail_id FROM wm_inventory inv WHERE inv.label_id = view_wm_movementpending.label_id AND inv.warehouse_id = {$warehouseId} LIMIT 1) as receiptdetail_id"),
            'labelno',
            'itemcode',
            'description',
            'moveuom',
            DB::raw('transactionno as receiptno'),
            'lotnum',
            'manufacturingdate',
            'expirydate',
            DB::raw('CAST(moveqty AS UNSIGNED) as moveqty'),
            'inventory_status',
            'total_unitweight',
            DB::raw('locationto_code as locationto'),
            DB::raw('locationto_type as locationtotype'),
            'inventory_id',
            'supcusname',
            'transactiondate',
            'warehouse_id',
            'created_at',
            'createdby',
            // Fixed: Get room description using subquery
            DB::raw("(
                SELECT wr.description 
                FROM wm_rooms wr 
                WHERE wr.id = (
                    SELECT wl.room_id 
                    FROM wm_location wl 
                    WHERE wl.id = view_wm_movementpending.locationto_id 
                    LIMIT 1
                )
            ) as toroomDescription"),
            DB::raw("(SELECT wl.locationgroup FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) AS locationgroup"),
            DB::raw("CASE WHEN (SELECT wl.isoverflow FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) = 1 THEN 'Yes' ELSE 'No' END AS isoverflow")
        ])
        ->get()
        ->map(function ($item) {
            $item->moveqty = (int) $item->moveqty;
            return $item;
        });

        return Inertia::render('WMS/storagemanagement/stock-confirm/index', [
            'masterlist' => $items,
        ]);
    }

    // Cancel route
   public function getToCancelItems(Request $request)
{
    $warehouseId = $request->user()->warehouse_id;

    $items = ViewWmMovementpending::where('warehouse_id', $warehouseId)
        ->where('movementcode', 'ST')
        ->select([
            DB::raw('movement_id as id'),
            'picklist_id',
            DB::raw("(SELECT inv.receiptdetail_id FROM wm_inventory inv WHERE inv.label_id = view_wm_movementpending.label_id AND inv.warehouse_id = {$warehouseId} LIMIT 1) as receiptdetail_id"),
            'labelno',
            'itemcode',
            'description',
            'moveuom',
            DB::raw('transactionno as receiptno'),
            'lotnum',
            'manufacturingdate',
            'expirydate',
            DB::raw('CAST(moveqty AS UNSIGNED) as moveqty'),
            'inventory_status',
            'total_unitweight',
            DB::raw('locationto_code as locationto'),
            DB::raw('locationto_type as locationtotype'),
            'inventory_id',
            'supcusname',
            'transactiondate',
            'warehouse_id',
            'created_at',
            'createdby',
            // Fixed: Get room description using subquery
            DB::raw("(
                SELECT wr.description 
                FROM wm_rooms wr 
                WHERE wr.id = (
                    SELECT wl.room_id 
                    FROM wm_location wl 
                    WHERE wl.id = view_wm_movementpending.locationto_id 
                    LIMIT 1
                )
            ) as toroomDescription"),
            DB::raw("(SELECT wl.locationgroup FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) AS locationgroup"),
            DB::raw("CASE WHEN (SELECT wl.isoverflow FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) = 1 THEN 'Yes' ELSE 'No' END AS isoverflow")
        ])
        ->get()
        ->map(function ($item) {
            $item->moveqty = (int) $item->moveqty;
            return $item;
        });

    return Inertia::render('WMS/storagemanagement/stock-cancel/index', [
        'masterlist' => $items,
    ]);
}

    public function confirmBatch(Request $request)
    {
        $request->validate([
            'batch_items' => 'required|array|min:1',
            'batch_items.*.warehouse_id' => 'required|integer',
            'batch_items.*.movementcode' => 'required|string',
            'batch_items.*.labelno' => 'required|string',
            'batch_items.*.loccode' => 'required|string', // destination
            'batch_items.*.inventorystatus' => 'required|string',
            'batch_items.*.total_unitweight' => 'nullable|numeric',
        ]);

        try {
            // DB::beginTransaction();

            $user = $request->user()->name;

            foreach ($request->input('batch_items') as $item) {
                // Call stored procedure sproc_100_wm_movementconfirmation
                // Parameters: warehouse, user, movecode, labelno, destination, devicetype, movestatus, total_unitweight
                DB::statement("CALL sproc_100_wm_movementconfirmation(?, ?, ?, ?, ?, ?, ?, ?)", [
                    $item['warehouse_id'],
                    $user,
                    $item['movementcode'],
                    $item['labelno'],
                    $item['loccode'],
                    'WEB', // devicetype
                    $item['inventorystatus'],
                    (float) ($item['total_unitweight'] ?? 0),
                ]);
            }

            // DB::commit();

            return redirect()->back()->with('success', 'Stock Transfer confirmed successfully.');
        } catch (\Exception $e) {
            // DB::rollBack();

            return redirect()->back()->withErrors(['error' => 'Error confirming stock transfer: ' . $e->getMessage()]);
        }
    }
    /**
     * Delete putaway batches (API endpoint) using Eloquent
     */
    public function deleteStockTransfer(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|min:1',
            'warehouse_id' => 'required|integer|min:1',
        ]);

        $warehouseId = $request->input('warehouse_id');
        $ids = $request->input('ids');

        // Use Eloquent to delete
        $deletedCount = WmMovement::where('warehouse_id', $warehouseId)
            ->where('movementcode', 'ST')
            ->whereIn('id', $ids)
            ->delete();

        if ($deletedCount > 0) {
            return redirect()->back()->with('success', "$deletedCount batch(es) deleted successfully.");
        }

        return redirect()->back()->withErrors(['error' => 'No matching batches found for the given IDs and warehouse.']);
    }

    public function saveBatchtoLocation(Request $request)
    {
        $request->validate([
            'inventory_id' => 'required|integer',
            'location_id' => 'required|integer',
            'quantity' => 'required|numeric|min:0.001',
            'total_unitweight' => 'nullable|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();

            $warehouseId = $request->user()->warehouse_id;
            $user = $request->user();

            // 1. Get Inventory
            $inventory = WmInventory::where('id', $request->inventory_id)
                ->where('warehouse_id', $warehouseId)
                ->firstOrFail();

            // 2. Get Target Location
            $location = WmLocation::where('id', $request->location_id)
                ->where('warehouse_id', $warehouseId)
                ->firstOrFail();

            // 3. Create Movement
            WmMovement::create([
                'warehouse_id' => $warehouseId,
                'inventory_id' => $inventory->id, // Use correct ID from model
                'receiptdetail_id' => $inventory->receiptdetail_id,
                'issuancedetail_id' => 0,
                'picklist_id' => 0,
                'locationto_id' => $location->id,
                'labelto_id' => 0,
                'total_unitweight' => $request->total_unitweight ? $request->total_unitweight : 0,
                'transaction_id' => 0,
                'movementcode' => 'ST',
                'moveqty' => $request->quantity,
                'moveuom' => $inventory->quantityuom,
                'moveupdatetime' => now(),
                'movedowndatetime' => now(),
                'movedby' => $user->name,
                'status' => 'O',
                'processingtype' => 'WEB',
                'createdby' => $user->name,
                'createdate' => now(),
                'qtyconfirmed' => 0,
                'lotconfirmed' => '',
                'lotnum' => $inventory->lotnum,
                'expirydate' => $inventory->expirydate,
                'manufacturingdate' => $inventory->manufacturingdate,
                'inventorystatus' => $inventory->status,
                'issuanceno' => ''
            ]);

            DB::commit();

            return redirect()->back()->with('success', 'Stock transfer saved successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => 'Error saving stock transfer: ' . $e->getMessage()]);
        }
    }

    public function saveBatchtoBatch(Request $request)
    {
        $request->validate([
            'inventory_id' => 'required|integer',
            'target_inventory_id' => 'required|integer',
            'quantity' => 'required|numeric|min:0.001',
        ]);

        try {
            DB::beginTransaction();

            $warehouseId = $request->user()->warehouse_id;
            $user = $request->user();

            // 1. Get Source Inventory
            $sourceInventory = \App\Models\Wms\WmInventory::where('id', $request->inventory_id)
                ->where('warehouse_id', $warehouseId)
                ->firstOrFail();

            // 2. Get Target Inventory
            $targetInventory = \App\Models\Wms\WmInventory::where('id', $request->target_inventory_id)
                ->where('warehouse_id', $warehouseId)
                ->firstOrFail();

            // 3. Create Movement
            WmMovement::create([
                'warehouse_id' => $warehouseId,
                'inventory_id' => $sourceInventory->id,
                'receiptdetail_id' => $sourceInventory->receiptdetail_id,
                'issuancedetail_id' => 0,
                'picklist_id' => 0,
                'locationto_id' => $targetInventory->location_id,
                'labelto_id' => $targetInventory->label_id,
                'transaction_id' => 0,
                'movementcode' => 'ST',
                'moveqty' => $request->quantity,
                'moveuom' => $sourceInventory->quantityuom,
                'moveupdatetime' => now(),
                'movedowndatetime' => now(),
                'movedby' => $user->name,
                'status' => 'O',
                'processingtype' => 'WEB',
                'createdby' => $user->name,
                'createdate' => now(),
                'qtyconfirmed' => 0,
                'lotconfirmed' => '',
                'lotnum' => $sourceInventory->lotnum,
                'expirydate' => $sourceInventory->expirydate,
                'manufacturingdate' => $sourceInventory->manufacturingdate,
                'inventorystatus' => $sourceInventory->status,
                'issuanceno' => ''
            ]);

            DB::commit();

            return redirect()->back()->with('success', 'Batch to Batch transfer saved successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => 'Error saving batch to batch transfer: ' . $e->getMessage()]);
        }
    }


    //Stock Transfer Piclist
    public function stockTransferPicklist(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;
        $picklistId = (int) $request->input('picklist_id');

        try {
            $picklistHeader = DB::table('wm_picklist')
                ->select(
                    'id',
                    'movementcode',
                    'printcount',
                    'picklisttype',
                    'printnotes',
                    'lastprintby',
                    'lastprintdate',
                    'primaryassignee',
                    'secondaryassignee',
                    'status',
                    'createdby',
                    'created_at',
                    DB::raw('(SELECT count(*) FROM wm_movement WHERE wm_movement.picklist_id = wm_picklist.id) as item_count')
                )
                ->where('warehouse_id', $warehouseId)
                ->where('movementcode', 'ST')
                ->where('status', '!=', 'C')
                ->orderBy('id', 'desc')
                ->get();

            $movementItems = $this->getMovementItems($warehouseId, $picklistId);

            return Inertia::render('WMS/storagemanagement/stock-picklist/index', [
                'picklistHeader' => $picklistHeader,
                'movementItems' => $movementItems,
                'picklistId' => $picklistId,
            ]);
        } catch (\Exception $e) {


            return Inertia::render('WMS/storagemanagement/stock-picklist/index', [
                'picklistHeader' => null,
                'movementItems' => [],
                'picklistId' => $picklistId,
                'error' => 'Internal server error',
            ]);
        }
    }

    public function itemDetail(Request $request): array
    {
        $warehouseId = $request->user()->warehouse_id;
        $picklistId = (int) $request->input('picklist_id');

        try {
            $movementItems = $this->getMovementItems($warehouseId, $picklistId);

            return $movementItems->toArray();
        } catch (\Exception $e) {
            Log::error('Error fetching item detail: ' . $e->getMessage());

            return [];
        }
    }

    public function stockTransferPickliststore(Request $request)
    {
        $header = $request->input('header');
        $details = $request->input('details');
        $user = $request->user();

        try {
            DB::beginTransaction();

            $picklistId = isset($header['id']) ? $header['id'] : 0;
            $currentDate = now();

            // 1. Create or Update Picklist Header
            if ($picklistId && $picklistId > 0) {
                // Update existing
                DB::table('wm_picklist')
                    ->where('id', $picklistId)
                    ->where('warehouse_id', $user->warehouse_id)
                    ->where('movementcode', 'ST')
                    ->update([
                        'movementcode' => $header['movementcode'] ?? 'PA',
                        'picklisttype' => $header['picklisttype'] ?? 'PICKER',
                        'printnotes' => $header['printnotes'] ?? '',
                        'primaryassignee' => $header['primaryassignee'] ?? '',
                        'secondaryassignee' => $header['secondaryassignee'] ?? '',
                        'status' => 'O', // Open
                        'updatedby' => $user->name,
                        'updated_at' => $currentDate,
                    ]);
            } else {
                // Create new
                $picklistId = DB::table('wm_picklist')->insertGetId([
                    'warehouse_id' => $user->warehouse_id,
                    'movementcode' => $header['movementcode'] ?? 'ST',
                    'printcount' => $header['printcount'] ?? 0,
                    'picklisttype' => $header['picklisttype'] ?? 'PICKER',
                    'printnotes' => $header['printnotes'] ?? '',
                    'primaryassignee' => $header['primaryassignee'] ?? '',
                    'secondaryassignee' => $header['secondaryassignee'] ?? '',
                    'status' => 'O',
                    'createdby' => $user->name,
                    'created_at' => $currentDate,
                ]);
            }

            // 2. Update Movement Items
            if (!empty($details) && is_array($details)) {
                foreach ($details as $item) {
                    $isSelected = filter_var($item['is_selected'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    $movementId = $item['id'];

                    if ($isSelected) {
                        DB::table('wm_movement')
                            ->where('id', $movementId)
                            ->update(['picklist_id' => $picklistId]);
                    } else {

                        DB::table('wm_movement')
                            ->where('id', $movementId)
                            ->update(['picklist_id' => 0]);
                    }
                }
            }

            DB::commit();

            return redirect()->back()->with('success', 'Picklist saved successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error saving picklist: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error saving picklist: ' . $e->getMessage());
        }
    }

    private function getMovementItems($warehouseId, $picklistId)
    {
        return DB::table('view_wm_movementpending')
            ->select(
                DB::raw('movement_id as id'),
                'warehouse_id',
                'picklist_id',
                'labelno',
                'itemcode',
                'description',
                'moveuom',
                DB::raw('transactionno as receiptno'),
                'lotnum',
                'manufacturingdate',
                'expirydate',
                DB::raw('CAST(moveqty AS UNSIGNED) as moveqty'),
                DB::raw('inventory_status as inventorystatus'),
                'locationfrom_code as locationfrom',
                'locationfrom_type as locationfromtype',
                DB::raw('locationto_code as locationto'),
                DB::raw('locationto_type as locationtotype'),
                'referenceno',
                DB::raw('(SELECT wl.locationgroup FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) as locationgroup'),
                DB::raw("CASE WHEN (SELECT wl.isoverflow FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) = 1 THEN 'Yes' ELSE 'No' END as isoverflow"),
                DB::raw('supcusname as supname'),
                DB::raw('transactiondate as receiptdate')
            )
            ->where('movementcode', 'ST')
            ->where('warehouse_id', $warehouseId)
            ->whereIn('picklist_id', [$picklistId, 0])
            ->get();
    }
    public function print(Request $request, $id)
    {
        $warehouseId = $request->user()->warehouse_id;

        try {
            $picklistHeader = DB::table('wm_picklist')
                ->where('id', $id)
                ->where('warehouse_id', $warehouseId)
                ->first();

            if (!$picklistHeader) {
                abort(404, 'Picklist not found');
            }

            $warehouse = DB::table('wm_warehouse')->where('id', $warehouseId)->first();
            $warehouseName = $warehouse ? $warehouse->description : '';

            // Fetch only items belonging to this picklist and sort by locationto
            $movementItems = DB::table('view_wm_movementpending')
                ->select(
                    DB::raw('movement_id as id'),
                    'warehouse_id',
                    'picklist_id',
                    'labelno',
                    'itemcode',
                    'description',
                    'moveuom',
                    'total_unitweight',
                    DB::raw('transactionno as receiptno'),
                    'lotnum',
                    'manufacturingdate',
                    'expirydate',
                    DB::raw('CAST(moveqty AS UNSIGNED) as moveqty'),
                    DB::raw('inventory_status as inventorystatus'),
                    'locationfrom_code as locationfrom',
                    'locationfrom_type as locationfromtype',
                    DB::raw('locationto_code as locationto'),
                    DB::raw('locationto_type as locationtotype'),
                    'referenceno',
                    DB::raw('(SELECT wl.locationgroup FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) as locationgroup'),
                    DB::raw("CASE WHEN (SELECT wl.isoverflow FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) = 1 THEN 'Yes' ELSE 'No' END as isoverflow"),
                    DB::raw('supcusname as supname'),
                    DB::raw('transactiondate as receiptdate')
                )
                ->where('movementcode', 'ST')
                ->where('warehouse_id', $warehouseId)
                ->where('picklist_id', $id)
                ->orderBy('locationto', 'asc')
                ->get();

            return Inertia::render('WMS/storagemanagement/stock-picklist/Print', [
                'header' => $picklistHeader,
                'details' => $movementItems,
                'date' => now()->format('l - F d, Y h:i a'),
                'warehouseName' => $warehouseName,
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching print data: ' . $e->getMessage());
            abort(500, 'Internal server error');
        }
    }
}
