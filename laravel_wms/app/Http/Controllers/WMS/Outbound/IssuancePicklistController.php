<?php

namespace App\Http\Controllers\WMS\Outbound;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class IssuancePicklistController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;
        $picklistId = (int) $request->input('picklist_id', 0);

        try {
            $picklistHeader = DB::table('wm_picklist')
                ->where('status', 'O')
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
                ->where('movementcode', 'SI')
                ->where('status', '!=', 'C')
                ->orderBy('id', 'desc')
                ->get();

            $movementItems = $this->getMovementItems($warehouseId, $picklistId);

            return Inertia::render('WMS/outbound/issuance-picklist/index', [
                'picklistHeader' => $picklistHeader,
                'movementItems' => $movementItems,
                'picklistId' => $picklistId,
            ]);
        } catch (\Exception $e) {
             return Inertia::render('WMS/outbound/issuance-picklist/index', [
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

   public function store(Request $request)
{
    $header = $request->input('header');
    $details = $request->input('details');
    $user = $request->user();

    try {
        DB::beginTransaction();

        $picklistId = isset($header['id']) && $header['id'] > 0 ? $header['id'] : 0;
        $currentDate = now();

        // 1. Create or Update Picklist Header
        if ($picklistId > 0) {
            // Update existing
            DB::table('wm_picklist')
                ->where('id', $picklistId)
                ->update([
                    'movementcode' => $header['movementcode'] ?? 'SI',
                    'picklisttype' => $header['picklisttype'] ?? 'PICKER',
                    'printnotes' => $header['printnotes'] ?? '',
                    'primaryassignee' => $header['primaryassignee'] ?? '',
                    'secondaryassignee' => $header['secondaryassignee'] ?? '',
                    'status' => 'O', // Open
                    'updatedby' => $user->name,
                    'updated_at' => $currentDate,
                ]);
        } else {
            // Create new picklist
            $picklistId = DB::table('wm_picklist')->insertGetId([
                'warehouse_id' => $user->warehouse_id,
                'movementcode' => $header['movementcode'] ?? 'SI',
                'printcount' => 0,
                'picklisttype' => $header['picklisttype'] ?? 'PICKER',
                'printnotes' => $header['printnotes'] ?? '',
                'primaryassignee' => $header['primaryassignee'] ?? '',
                'secondaryassignee' => $header['secondaryassignee'] ?? '',
                'status' => 'O',
                'createdby' => $user->name,
                'created_at' => $currentDate,
            ]);
        }

        // 2. Update Movement Items - Save picklist_id to selected movements
        if (!empty($details) && is_array($details)) {
            foreach ($details as $item) {
                $isSelected = filter_var($item['is_selected'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $movementId = $item['id'];

                if ($movementId && $movementId > 0) {
                    if ($isSelected) {
                        // Assign this movement to the picklist
                        $updated = DB::table('wm_movement')
                            ->where('id', $movementId)
                            ->update([
                                'picklist_id' => $picklistId,
                                'updated_by' => $user->name,
                                'updated_at' => $currentDate
                            ]);

                        Log::info("Updated movement {$movementId} - set picklist_id to {$picklistId}, affected: {$updated}");
                    } else {
                        // Remove this movement from the picklist
                        $updated = DB::table('wm_movement')
                            ->where('id', $movementId)
                            ->where('picklist_id', $picklistId) // Only remove if it belongs to this picklist
                            ->update([
                                'picklist_id' => 0,
                                'updated_by' => $user->name,
                                'updated_at' => $currentDate
                            ]);

                        Log::info("Updated movement {$movementId} - set picklist_id to 0, affected: {$updated}");
                    }
                }
            }
        }

        // 3. Update picklist print count if there are selected items
        $selectedCount = collect($details)->filter(function($item) {
            return filter_var($item['is_selected'] ?? false, FILTER_VALIDATE_BOOLEAN);
        })->count();

        if ($selectedCount > 0) {
            DB::table('wm_picklist')
                ->where('id', $picklistId)
                ->increment('printcount');
        }

        DB::commit();

        Audit::create([
            'user_type' => get_class($user),
            'user_id' => $user->id ?? null,
            'event' => $picklistId > 0 ? 'update' : 'create',
            'auditable_type' => 'WmPicklist',
            'auditable_id' => $picklistId,
            'old_values' => null, // For simplicity, not capturing old values here
            'new_values' => [
                'header' => $header,
                'details_count' => count($details),
            ],
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        // Return the picklist ID so frontend can use it
        return redirect()->back()->with([
            'success' => 'Picklist saved successfully.',
            'data' => [
                'picklist_id' => $picklistId,
            ],
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Error saving picklist: ' . $e->getMessage());
        Log::error('Stack trace: ' . $e->getTraceAsString());
        return redirect()->back()->with('error', 'Error saving picklist: ' . $e->getMessage());
    }
}

    private function getMovementItems($warehouseId, $picklistId)
{
    $query = DB::table('view_wm_movementpending')
        ->select(
            DB::raw('movement_id as id'),
            'warehouse_id',
            'picklist_id',
            'labelno',
            'itemcode',
            'description',
            'moveuom',
            DB::raw('transactionno as receiptno'),
            DB::raw('transactionno as issuanceno'),
            'lotnum',
            'manufacturingdate',
            'expirydate',
            DB::raw('CAST(moveqty AS UNSIGNED) as moveqty'),
            DB::raw('CAST(moveqty AS UNSIGNED) as qtyreceived'),
            DB::raw('inventory_status as inventorystatus'),
            'locationfrom_code',
            'locationfrom_type',
            'locationto_code',
            'locationto_type',
            'referenceno',
            'total_unitweight',
            DB::raw('(SELECT wl.locationgroup FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) as locationgroup'),
            DB::raw("CASE WHEN (SELECT wl.isoverflow FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) = 1 THEN 'Yes' ELSE 'No' END as isoverflow"),
            DB::raw('supcusname as supname'),
            DB::raw('transactiondate as receiptdate')
        )
        ->where('movementcode', 'SI')
        ->where('warehouse_id', $warehouseId);

    // If picklistId is provided, get movements that are either unassigned (0) OR already in this picklist
    if ($picklistId > 0) {
        $query->whereIn('picklist_id', [0, $picklistId]);
    } else {
        $query->where('picklist_id', 0);
    }

    return $query->get();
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
                    DB::raw('transactionno as receiptno'),
                    DB::raw('transactionno as issuanceno'),
                    'lotnum',
                    'manufacturingdate',
                    'expirydate',
                    DB::raw('CAST(moveqty AS UNSIGNED) as moveqty'),
                    DB::raw('CAST(moveqty AS UNSIGNED) as qtyreceived'),
                    DB::raw('inventory_status as inventorystatus'),
                    'locationfrom_code as locationfrom',
                    'locationfrom_type as locationfromtype',
                    DB::raw('locationto_code as locationto'),
                    DB::raw('locationto_type as locationtotype'),
                    'referenceno',
                    'total_unitweight',
                    DB::raw('(SELECT wl.locationgroup FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) as locationgroup'),
                    DB::raw("CASE WHEN (SELECT wl.isoverflow FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) = 1 THEN 'Yes' ELSE 'No' END as isoverflow"),
                    DB::raw('supcusname as supname'),
                    DB::raw('transactiondate as receiptdate')
                )
                ->where('movementcode', 'SI')
                ->where('warehouse_id', $warehouseId)
                ->where('picklist_id', $id)
                ->orderBy('locationto', 'asc')
                ->get();

            return Inertia::render('WMS/outbound/issuance-picklist/Print', [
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
