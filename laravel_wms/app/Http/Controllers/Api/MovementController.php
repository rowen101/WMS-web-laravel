<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wms\Views\ViewWmInventoryrecord;
use App\Models\Wms\Views\ViewWmMovementpending;
use App\Models\Wms\WmIssuancedetail;
use App\Models\Wms\WmIssuanceheader;
use App\Models\Wms\WmLocation;
use App\Models\Wms\WmMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MovementController extends Controller
{
    public function getPutawayItems(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        $items = ViewWmInventoryrecord::where('warehouse_id', $warehouseId)
            ->where('locationtype', 'RECEIVING')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('wm_movement as mh')
                    ->whereRaw('mh.inventory_id = view_wm_inventoryrecord.inventory_id')
                    ->where('mh.movementcode', 'PA')
                    ->whereRaw('mh.receiptdetail_id = view_wm_inventoryrecord.receiptdetail_id');
            })
            ->select([
                'warehouse_id',
                'inventory_id',
                'labelno',
                'itemcode',
                'description',
                'quantity',
                'lotnum',
                'quantityuom',
                'manufacturingdate',
                'expirydate',
                'status',
                'receiptno',
                'created_at',
                'supname',
                'receiptdetail_id',
                'label_id',
                'location_id',
                'loccode',
                'locationtype',
                'receiptdate',
            ])
            ->get()
            ->map(function ($item) {
                $item->quantity = (float) $item->quantity;
                return $item;
            });

        return response()->json($items);
    }

    public function getStockTransferItems(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        $items = ViewWmInventoryrecord::where('warehouse_id', $warehouseId)
            ->where('locationtype', '!=', 'RECEIVING')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('wm_movement as mh')
                    ->whereRaw('mh.inventory_id = view_wm_inventoryrecord.inventory_id')
                    ->where('mh.movementcode', 'ST');
            })
            ->select([
                'warehouse_id',
                'inventory_id',
                'labelno',
                'itemcode',
                'description',
                'quantity',
                'lotnum',
                'quantityuom',
                'manufacturingdate',
                'expirydate',
                'status',
                'receiptno',
                'created_at',
                'supname',
                'receiptdetail_id',
                'label_id',
                'location_id',
                'loccode',
                'locationtype',
                'receiptdate',
            ])
            ->get()
            ->map(function ($item) {
                $item->quantity = (float) $item->quantity;
                return $item;
            });

        return response()->json($items);
    }

    public function getStockIssuanceItems(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        $items = ViewWmInventoryrecord::where('warehouse_id', $warehouseId)
            ->whereNotIn('locationtype', ['RECEIVING', 'SHIPPING'])
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('wm_movement as mh')
                    ->whereRaw('mh.inventory_id = view_wm_inventoryrecord.inventory_id')
                    ->where('mh.movementcode', 'SI');
            })
            ->select([
                'warehouse_id',
                'inventory_id',
                'labelno',
                'itemcode',
                'description',
                'quantity',
                'lotnum',
                'quantityuom',
                'manufacturingdate',
                'expirydate',
                'status',
                'receiptno',
                'created_at',
                'supname',
                'receiptdetail_id',
                'label_id',
                'location_id',
                'loccode',
                'locationtype',
                'receiptdate',
            ])
            ->get()
            ->map(function ($item) {
                $item->quantity = (float) $item->quantity;
                return $item;
            });

        return response()->json($items);
    }

    public function getStockTransferByLocationItems(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        $items = ViewWmInventoryrecord::where('warehouse_id', $warehouseId)
            ->where('locationtype', '!=', 'RECEIVING')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('wm_movement as mh')
                    ->whereRaw('mh.inventory_id = view_wm_inventoryrecord.inventory_id')
                    ->where('mh.movementcode', 'ST');
            })
            ->select([
                'warehouse_id',
                'inventory_id',
                'labelno',
                'itemcode',
                'description',
                'quantity',
                'lotnum',
                'quantityuom',
                'manufacturingdate',
                'expirydate',
                'status',
                'receiptno',
                'created_at',
                'supname',
                'receiptdetail_id',
                'label_id',
                'location_id',
                'loccode',
                'locationtype',
                'receiptdate',
            ])
            ->get()
            ->map(function ($item) {
                $item->quantity = (float) $item->quantity;
                return $item;
            });

        return response()->json($items);
    }

    public function getLocation(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;
        $loccode = $request->query('loccode');
        $search = $request->input('search');
        $excludeLocation = $request->input('excludeLocation');

        if (!$loccode && !$search) {
            return response()->json(['message' => 'loccode or search parameter is required'], 400);
        }

        $query = WmLocation::where('warehouse_id', $warehouseId)
            ->where('isactive', 1)
            ->whereNotIn('locationtype', ['RECEIVING', 'SHIPPING']);

        if ($excludeLocation) {
            $query->where('loccode', '!=', $excludeLocation);
        }

        if ($loccode) {
            $query->where('loccode', $loccode);
        } elseif ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('loccode', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        try {
            $locations = $query->withCount(['inventory' => function ($q) {
                $q->where('location_id', '=', DB::raw('wm_location.id'));
            }])
                ->get()
                ->map(function ($location) {
                    // Calculate AvailableBatchCapacity: batchcapacity - count of inventory items in location
                    $location->AvailableBatchCapacity = $location->batchcapacity - $location->inventory_count;
                    return $location;
                })
                ->filter(function ($location) {
                    return $location->AvailableBatchCapacity > 0;
                })
                ->sortBy('loccode')
                ->values()
                ->map(function ($location) {
                    return [
                        'id' => $location->id,
                        'loccode' => $location->loccode,
                        'locationtype' => $location->locationtype,
                        'abccode' => $location->abccode,
                        'description' => $location->description,
                        'batchcapacity' => $location->batchcapacity,
                        'inventory_count' => $location->inventory_count,
                        'AvailableBatchCapacity' => $location->AvailableBatchCapacity
                    ];
                });

            if ($loccode && $locations->isEmpty()) {
                return response()->json(['message' => 'Location not found or has no available capacity'], 404);
            }

            // If searching by loccode, return single location; if searching by string, return collection
            if ($loccode) {
                return response()->json($locations->first());
            }

            return response()->json($locations);
        } catch (\Exception $e) {
            // Log the exception here
            return response()->json(['message' => 'An error occurred while retrieving location.'], 500);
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
            $query->where('itemcode', $itemCode);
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
                    ->orWhere('itemcode', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        try {
            $batches = $query->get()
                ->map(function ($batch) {
                    return [
                        'id' => $batch->id,
                        'inventory_id' => $batch->inventory_id,
                        'labelno' => $batch->labelno,
                        'itemcode' => $batch->itemcode,
                        'description' => $batch->description,
                        'quantity' => (float) $batch->quantity,
                        'quantityuom' => $batch->quantityuom,
                        'lotnum' => $batch->lotnum,
                        'loccode' => $batch->loccode,
                        'locationtype' => $batch->locationtype,
                        'location_id' => $batch->location_id,
                    ];
                });

            return response()->json($batches);
        } catch (\Exception $e) {
            // Log the exception here
            return response()->json(['message' => 'An error occurred while retrieving batches.'], 500);
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|integer|exists:wm_warehouse,id',
            'inventory_id' => 'required|integer|exists:wm_inventory,id',
            'receiptdetail_id' => 'nullable|integer',
            'issuancedetail_id' => 'nullable|integer',
            'transaction_id' => 'nullable|integer',
            'picklist_id' => 'nullable|integer',
            'locationto_id' => 'required|integer|exists:wm_location,id',
            'labelto_id' => 'nullable|integer',
            'movementcode' => 'required|string|max:20',
            'moveqty' => 'required|numeric|min:0',
            'moveuom' => 'nullable|string|max:10',
            'moveupdatetime' => 'required|date',
            'movedowndatetime' => 'nullable|date',
            'movedby' => 'required|string|max:50',
            'status' => 'nullable|string|max:20',
            'processingtype' => 'nullable|string|max:50',
            'createdby' => 'required|string|max:50',
            'qtyconfirmed' => 'nullable|numeric|min:0',
            'lotconfirmed' => 'nullable|string|max:20',
            'lotnum' => 'nullable|string|max:100',
            'expirydate' => 'nullable|date',
            'manufacturingdate' => 'nullable|date',
            'inventorystatus' => 'nullable|string|max:20',
            'issuanceno' => 'nullable|string|max:50',
        ]);

        $movement = WmMovement::create([
            'warehouse_id' => $validated['warehouse_id'],
            'inventory_id' => $validated['inventory_id'],
            'receiptdetail_id' => $validated['receiptdetail_id'] ?? null,
            'issuancedetail_id' => $validated['issuancedetail_id'] ?? null,
            'transaction_id' => $validated['transaction_id'] ?? null,
            'picklist_id' => $validated['picklist_id'] ?? null,
            'locationto_id' => $validated['locationto_id'],
            'labelto_id' => $validated['labelto_id'] ?? null,
            'movementcode' => $validated['movementcode'],
            'moveqty' => $validated['moveqty'],
            'moveuom' => $validated['moveuom'] ?? null,
            'moveupdatetime' => $validated['moveupdatetime'],
            'movedowndatetime' => $validated['movedowndatetime'] ?? null,
            'movedby' => $validated['movedby'],
            'status' => $validated['status'] ?? null,
            'processingtype' => $validated['processingtype'] ?? null,
            'createdby' => $validated['createdby'],
            'qtyconfirmed' => $validated['qtyconfirmed'] ?? null,
            'lotconfirmed' => $validated['lotconfirmed'] ?? null,
            'lotnum' => $validated['lotnum'] ?? null,
            'expirydate' => $validated['expirydate'] ?? null,
            'manufacturingdate' => $validated['manufacturingdate'] ?? null,
            'inventorystatus' => $validated['inventorystatus'] ?? null,
            'issuanceno' => $validated['issuanceno'] ?? null,
        ]);

        if (!empty($validated['issuancedetail_id'])) {
            $issuanceDetail = WmIssuancedetail::find($validated['issuancedetail_id']);

            if ($issuanceDetail) {
                $issuanceHeader = WmIssuanceheader::find($issuanceDetail->issuanceheader_id);

                if ($issuanceHeader) {
                    $issuanceHeader->update(['status' => 'P']);
                }
            }
        }

        return response()->json([
            'message' => 'Movement saved successfully',
            'data' => $movement,
        ], 201);
    }

    public function getStockTransferToConfirm(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        // Get movement pending items for ST (Stock Transfer)
        $items = ViewWmMovementpending::where('warehouse_id', $warehouseId)
            ->where('movementcode', 'ST')
            ->select([
                DB::raw('movement_id as id'),
                'labelno',
                'itemcode',
                'description',
                'moveuom',
                'lotnum',
                'manufacturingdate',
                'expirydate',
                'locationto_id',
                DB::raw('CAST(moveqty AS UNSIGNED) as moveqty'),
                DB::raw('inventory_status as inventorystatus'),
                DB::raw('locationto_code as locationto'),
                DB::raw('locationto_type as locationtotype'),
                'inventory_id',
                'supcusname',
                'transactiondate',
                'warehouse_id',
                DB::raw("'ST' as movementcode"),

                DB::raw("(SELECT wl.locationgroup FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) AS locationgroup"),
                DB::raw("CASE WHEN (SELECT wl.isoverflow FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) = 1 THEN 'Yes' ELSE 'No' END AS isoverflow")
            ])
            ->get()
            ->map(function ($item) {
                $item->moveqty = (int) $item->moveqty;
                return $item;
            });

        return response()->json($items);
    }

    public function confirmStockTransfer(Request $request)
    {
        $request->validate([
            'batch_items' => 'required|array|min:1',
            'batch_items.*.warehouse_id' => 'required|integer',
            'batch_items.*.movementcode' => 'required|string',
            'batch_items.*.labelno' => 'required|string',
            'batch_items.*.loccode' => 'required|string', // destination
            'batch_items.*.inventorystatus' => 'required|string',
        ]);

        try {
            // DB::beginTransaction();

            $user = $request->user()->name;

            foreach ($request->input('batch_items') as $item) {
                DB::statement("CALL sproc_100_wm_movementconfirmation(?, ?, ?, ?, ?, ?, ?)", [
                    $item['warehouse_id'],
                    $user,
                    $item['movementcode'],
                    $item['labelno'],
                    $item['loccode'],
                    'Mobile', // devicetype
                    $item['inventorystatus']
                ]);
            }

            // DB::commit();

            return response()->json([
                'message' => 'Stock Transfer confirmed successfully',
            ], 200);
        } catch (\Exception $e) {
            // DB::rollBack();

            return response()->json([
                'message' => 'Error confirming stock transfer: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function addReplenishment(Request $request)
    {
        // Validate the outer structure and the batch array
        $request->validate([
            'batch_items' => 'required|array',
            'batch_items.*.itemmasterid' => 'required|integer',
            'batch_items.*.warehouseid' => 'required|integer'
        ]);

        DB::beginTransaction();

        try {
            // Use the authenticated user's name
            $userName = $request->user()->name;

            foreach ($request->input('batch_items') as $item) {
                // Execute the Stored Procedure
                DB::statement("CALL sproc_wm_casereplenishment(?, ?, ?, ?, ?, ?, ?)", [
                    $item['itemmasterid'],
                    $item['warehouseid'],
                    $userName
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Add Replenishment confirmed successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Error confirming add replenishment',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
