<?php

namespace App\Http\Controllers\WMS\Movement;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use App\Models\Wms\Views\ViewWmLocation;
use App\Models\Wms\WmMovement;
use App\Models\Wms\WmWarehouse;
use App\Models\Wms\WmLocation;
use App\Models\Wms\WmIssuanceDetail;
use App\Models\Wms\WmIssuanceHeader;
use App\Models\Wms\WmRoom;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
class MovementController extends Controller
{
    /**
     * Display a listing of the movements.
     */
    public function index(Request $request): Response
    {
        $query = WmMovement::with(['warehouse', 'inventory.itemMaster', 'location']);

        // Apply search filter
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('movementcode', 'like', "%{$search}%")
                  ->orWhere('movedby', 'like', "%{$search}%")
                  ->orWhere('processingtype', 'like', "%{$search}%");
            });
        }

        // Apply warehouse filter
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->get('warehouse_id'));
        }

        // Apply location filter
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->get('location_id'));
        }

        // Apply movement code filter
        if ($request->filled('movementcode')) {
            $query->where('movementcode', $request->get('movementcode'));
        }

        // Apply status filter
        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        // Apply date range filter
        if ($request->filled('date_from')) {
            $query->whereDate('moveupdatetime', '>=', $request->get('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('moveupdatetime', '<=', $request->get('date_to'));
        }

        $movements = $query->orderBy('moveupdatetime', 'desc')
            ->paginate(10)
            ->withQueryString();

        $warehouses = WmWarehouse::where('isactive', 1)
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get();

        // Get unique movement codes for filter
        $movementCodes = WmMovement::distinct()
            ->pluck('movementcode')
            ->filter()
            ->sort()
            ->values();

        return Inertia::render('WMS/Movement/Index', [
            'movements' => $movements,
            'warehouses' => $warehouses,
            'movementCodes' => $movementCodes,
            'filters' => $request->only(['search', 'warehouse_id', 'location_id', 'movementcode', 'status', 'date_from', 'date_to']),
        ]);
    }

    /**
     * Show the form for creating a new movement.
     */


    /**
     * Store a newly created movement in storage.
     */
   public function store(Request $request)
    {
        try {
            // Validate the request
            $validated = $request->validate([
                'warehouse_id' => 'required|integer|exists:wm_warehouse,id',
                'inventory_id' => 'required|integer|exists:wm_inventory,id',
                'receiptdetail_id' => 'nullable|integer',
                'issuancedetail_id' => 'nullable|integer',
                'transaction_id' => 'nullable|integer',
                'picklist_id' => 'nullable|integer',
                'locationto_id' => 'required|integer|exists:wm_location,id',
                'labelto_id' => 'nullable|integer|exists:wm_label,id',
                'movementcode' => 'required|string|max:20',
                'moveqty' => 'required|numeric|min:0',
                'moveuom' => 'nullable|string|max:10',
                'moveupdatetime' => 'required|date',
                'movedowndatetime' => 'nullable|date',
                'movedby' => 'required|string|max:50',
                'status' => 'nullable|string|max:20',
                'total_unitweight' => 'nullable|numeric|min:0',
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

            // Create the movement record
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
                'total_unitweight' => $validated['total_unitweight'],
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
                'total_unitweight' => $validated['total_unitweight'] ?? null,
            ]);

            // Update issuance header status if this movement is related to an issuance
            if (!empty($validated['issuancedetail_id'])) {
                $issuanceDetail = WmIssuancedetail::find($validated['issuancedetail_id']);

                if ($issuanceDetail) {
                    $issuanceHeader = WmIssuanceheader::find($issuanceDetail->issuanceheader_id);

                    if ($issuanceHeader) {
                        $issuanceHeader->update(['status' => 'P']); // Assuming 'P' means "Processed"
                    }
                }
            }

            DB::commit();

            Audit::create([
                'user_type' => get_class($request->user()),
                'user_id' => $request->user()->id ?? null,
                'event' => 'create',
                'auditable_type' => WmMovement::class,
                'auditable_id' => $movement->id,
                'old_values' => null,
                'url' => request()->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'new_values' => $movement->toArray(),
            ]);

            // Return JSON response similar to .NET CreatedAtAction
            return response()->json([
                'message' => 'Movement record created successfully.',
                'data' => $movement,
                'id' => $movement->id
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            DB::rollBack();


            return response()->json([
                'error' => 'An error occurred while processing your request.',
                'message' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
    /**
     * Display the specified movement.
     */
    public function show(WmMovement $movement): Response
    {
        $movement->load([
            'warehouse',
            'inventory.itemMaster',
            'receiptDetail',
            'location'
        ]);

        return Inertia::render('WMS/Movement/Show', [
            'movement' => $movement,
        ]);
    }

    /**
     * Show the form for editing the specified movement.
     */
    public function edit(WmMovement $movement): Response
    {
        $warehouses = WmWarehouse::where('isactive', 1)
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get();

        $locations = WmLocation::where('warehouse_id', $movement->warehouse_id)
            ->where('isactive', 1)
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get();

        return Inertia::render('WMS/Movement/Edit', [
            'movement' => $movement,
            'warehouses' => $warehouses,
            'locations' => $locations,
        ]);
    }

    /**
     * Update the specified movement in storage.
     */
    public function update(Request $request, WmMovement $movement): RedirectResponse
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:wm_warehouse,id',
            'inventory_id' => 'required|exists:wm_inventory,id',
            'receiptdetail_id' => 'nullable|exists:wm_receiptdetail,id',
            'location_id' => 'required|exists:wm_location,id',
            'movementcode' => 'required|string|max:20',
            'moveqty' => 'required|numeric|min:0',
            'moveuom' => 'nullable|string|max:10',
            'moveupdatetime' => 'required|date',
            'movedowndatetime' => 'nullable|date',
            'movedby' => 'required|string|max:50',
            'status' => 'nullable|string|max:20',
            'processingtype' => 'nullable|string|max:50',
        ]);

        $movement->update($validated);

        Audit::create([
            'user_type' => get_class($request->user()),
            'user_id' => $request->user()->id ?? null,
            'event' => 'update',
            'auditable_type' => WmMovement::class,
            'auditable_id' => $movement->id,
            'old_values' => $movement->getOriginal(),
            'url' => request()->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'new_values' => $movement->getChanges(),
        ]);

        return redirect()->route('wms.movements.index')
            ->with('success', 'Movement record updated successfully.');
    }

    /**
     * Remove the specified movement from storage.
     */
    public function destroy(WmMovement $movement): RedirectResponse
    {
        Audit::create([
            'user_type' => get_class($request->user()),
            'user_id' => $request->user()->id ?? null,
            'event' => 'delete',
            'auditable_type' => WmMovement::class,
            'auditable_id' => $movement->id,
            'old_values' => $movement->toArray(),
            'new_values' => null,
        ]);

        $movement->delete();

        return redirect()->route('wms.movements.index')
            ->with('success', 'Movement record deleted successfully.');
    }

    /**
     * Get movement history for an inventory item
     */
    public function getMovementHistory(Request $request)
    {
        $inventoryId = $request->get('inventory_id');

        if (!$inventoryId) {
            return response()->json([]);
        }

        $movements = WmMovement::with(['location', 'warehouse'])
            ->where('inventory_id', $inventoryId)
            ->orderBy('moveupdatetime', 'desc')
            ->get()
            ->map(function ($movement) {
                return [
                    'id' => $movement->id,
                    'movementcode' => $movement->movementcode,
                    'moveqty' => $movement->moveqty,
                    'moveuom' => $movement->moveuom,
                    'moveupdatetime' => $movement->moveupdatetime,
                    'movedby' => $movement->movedby,
                    'status' => $movement->status,
                    'processingtype' => $movement->processingtype,
                    'location' => $movement->location,
                    'warehouse' => $movement->warehouse,
                ];
            });

        return response()->json($movements);
    }

    /**
     * Get available locations for a warehouse dry
     */
    public function getAvailableLocations($warehouseId)
    {

        if ($warehouseId <= 0) {
            return response()->json(['message' => 'Warehouse ID must be a positive integer.'], 400);
        }

        try {
            $locationTable = (new ViewWmLocation())->getTable();

            $inventoryCounts = DB::table('wm_inventory')
                ->select('location_id', DB::raw('COUNT(DISTINCT label_id) AS inventory_count'))
                ->groupBy('location_id');

            $movementCounts = DB::table('wm_movement AS mov')
                ->join('wm_inventory AS inv', 'inv.id', '=', 'mov.inventory_id')
                ->where('mov.status', 'O')
                ->select(DB::raw('mov.locationto_id AS location_id'), DB::raw('COUNT(DISTINCT inv.label_id) AS movement_count'))
                ->groupBy('mov.locationto_id');

            $locations = ViewWmLocation::query()
                ->leftJoinSub($inventoryCounts, 'inv_counts', function ($join) use ($locationTable) {
                    $join->on($locationTable . '.id', '=', 'inv_counts.location_id');
                })
                ->leftJoinSub($movementCounts, 'mov_counts', function ($join) use ($locationTable) {
                    $join->on($locationTable . '.id', '=', 'mov_counts.location_id');
                })
                ->where($locationTable . '.warehouse_id', $warehouseId)
                ->where($locationTable . '.isactive', 1)
                ->whereNotIn($locationTable . '.locationtype', ['RECEIVING', 'SHIPPING'])
                ->whereRaw('(COALESCE(' . $locationTable . '.batchcapacity, 0) - (COALESCE(inv_counts.inventory_count, 0) + COALESCE(mov_counts.movement_count, 0))) > 0')
                ->select([
                    $locationTable . '.*',
                    DB::raw('COALESCE(inv_counts.inventory_count, 0) AS inventory_count'),
                    DB::raw('COALESCE(mov_counts.movement_count, 0) AS movement_count'),
                ])
                ->orderBy($locationTable . '.loccode')
                ->get()
                ->map(function ($location) {
                    $utilizedQty = (int) ($location->inventory_count ?? 0) + (int) ($location->movement_count ?? 0);
                    $available = ($location->batchcapacity ?? 0) - $utilizedQty;
                    if ($available < 0) {
                        $available = 0;
                    }

                    return [
                        'Id' => $location->id,
                        'LocCode' => $location->loccode,
                        'LocationType' => $location->locationtype,
                        'ABCCode' => $location->abccode,
                        'Description' => $location->description,
                        'AvailableBatchCapacity' => $available,
                        'BatchCapacity' => $location->batchcapacity,
                        'IsOverflow' => $location->isoverflow,
                        'UtilizedQty' => $utilizedQty,
                    ];
                });

            return response()->json($locations);
        } catch (\Exception $e) {
            // Log the exception here
            return response()->json(['message' => 'An error occurred while retrieving available locations.'], 500);
        }
    }

    /**
     * List of rooms for a warehouse
     */
    public function getRooms($warehouseId)
    {
        if ($warehouseId <= 0) {
            return response()->json(['message' => 'Warehouse ID must be a positive integer.'], 400);
        }

        try {
            $rooms = WmRoom::where('warehouse_id', $warehouseId)
                ->where('status', 'A')
                ->select('id', 'code', 'description')
                ->distinct()
                ->orderBy('code')
                ->get();

            return response()->json($rooms);
        } catch (\Exception $e) {
            // Log the exception here
            return response()->json(['message' => 'An error occurred while retrieving rooms.'], 500);
        }
    }
 /**
     * Get available locations for a warehouse cold
     */
 /**
 * Get available locations for a warehouse cold
 */
public function getAvailableRoomsLocations($roomId, $warehouseId, Request $request)
{
    if ($warehouseId <= 0) {
        return response()->json(['message' => 'Warehouse ID must be a positive integer.'], 400);
    }

    $excludeLocation = $request->input('excludeLocation');

    try {
        $locationTable = (new ViewWmLocation())->getTable();

        $inventoryCounts = DB::table('wm_inventory')
            ->select('location_id', DB::raw('COUNT(DISTINCT label_id) AS inventory_count'))
            ->groupBy('location_id');

        $movementCounts = DB::table('wm_movement AS mov')
            ->join('wm_inventory AS inv', 'inv.id', '=', 'mov.inventory_id')
            ->where('mov.status', 'O')
            ->select(DB::raw('mov.locationto_id AS location_id'), DB::raw('COUNT(DISTINCT inv.label_id) AS movement_count'))
            ->groupBy('mov.locationto_id');

        $query = ViewWmLocation::query()
            ->leftJoinSub($inventoryCounts, 'inv_counts', function ($join) use ($locationTable) {
                $join->on($locationTable . '.id', '=', 'inv_counts.location_id');
            })
            ->leftJoinSub($movementCounts, 'mov_counts', function ($join) use ($locationTable) {
                $join->on($locationTable . '.id', '=', 'mov_counts.location_id');
            })
            ->where($locationTable . '.warehouse_id', $warehouseId)
            ->where($locationTable . '.room_id', $roomId)
            ->where($locationTable . '.isactive', 1)
            ->whereNotIn($locationTable . '.locationtype', ['RECEIVING', 'SHIPPING'])
            ->whereRaw('(COALESCE(' . $locationTable . '.batchcapacity, 0) - (COALESCE(inv_counts.inventory_count, 0) + COALESCE(mov_counts.movement_count, 0))) > 0')
            ->select([
                $locationTable . '.*',
                DB::raw('COALESCE(inv_counts.inventory_count, 0) AS inventory_count'),
                DB::raw('COALESCE(mov_counts.movement_count, 0) AS movement_count'),
            ]);

        if ($excludeLocation) {
            $query->where($locationTable . '.loccode', '!=', $excludeLocation);
        }

        $locations = $query
            ->orderBy($locationTable . '.loccode')
            ->get()
            ->map(function ($location) {
                $utilizedQty = (int) ($location->inventory_count ?? 0) + (int) ($location->movement_count ?? 0);
                $available = ($location->batchcapacity ?? 0) - $utilizedQty;
                if ($available < 0) {
                    $available = 0;
                }

                return [
                    'Id' => $location->id,
                    'LocCode' => $location->loccode,
                    'LocationType' => $location->locationtype,
                    'ABCCode' => $location->abccode,
                    'Description' => $location->description,
                    'AvailableBatchCapacity' => $available,
                    'BatchCapacity' => $location->batchcapacity,
                    'IsOverflow' => $location->isoverflow,
                    'UtilizedQty' => $utilizedQty,
                ];
            });

        return response()->json($locations);
    } catch (\Exception $e) {
        // Log the exception here
        return response()->json(['message' => 'An error occurred while retrieving available locations.'], 500);
    }
}
    /**
     * Get movement summary by date range
     */
    public function summary(Request $request): Response
    {
        $dateFrom = $request->get('date_from', now()->subDays(30)->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));
        $warehouseId = $request->get('warehouse_id');

        $query = WmMovement::with(['warehouse', 'inventory.itemMaster'])
            ->whereBetween('moveupdatetime', [$dateFrom, $dateTo]);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $movements = $query->get();

        // Group by movement code
        $summary = $movements->groupBy('movementcode')->map(function ($group, $code) {
            return [
                'movementcode' => $code,
                'total_movements' => $group->count(),
                'total_quantity' => $group->sum('moveqty'),
                'unique_items' => $group->pluck('inventory.itemmaster_id')->unique()->count(),
            ];
        })->values();

        // Group by processing type
        $processingTypeSummary = $movements->groupBy('processingtype')->map(function ($group, $type) {
            return [
                'processingtype' => $type ?: 'Unknown',
                'total_movements' => $group->count(),
                'total_quantity' => $group->sum('moveqty'),
            ];
        })->values();

        $warehouses = WmWarehouse::where('isactive', 1)
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get();

        return Inertia::render('WMS/Movement/Summary', [
            'summary' => $summary,
            'processingTypeSummary' => $processingTypeSummary,
            'warehouses' => $warehouses,
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'warehouse_id' => $warehouseId,
            ],
        ]);
    }
}
