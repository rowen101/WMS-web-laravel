<?php

namespace App\Http\Controllers\WMS\Inbound;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PutAwayPicklistController extends Controller
{
    public function index(Request $request): Response
    {
        $warehouseId = $request->user()->warehouse_id;
        $picklistId = (int) $request->input('picklist_id', 0);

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
                ->where('movementcode', 'PA')
                ->where('status', '!=', 'C')
                ->orderBy('id', 'desc')
                ->get();

            $movementItems = $this->getMovementItems($warehouseId, $picklistId);

            return Inertia::render('WMS/inbound/put-away-picklist/index', [
                'receiptHeaders' => $picklistHeader,
                'movementItems' => $movementItems,
                'picklistId' => $picklistId,
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching put away picklist: ' . $e->getMessage());

            return Inertia::render('WMS/inbound/put-away-picklist/index', [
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
        $picklistId = (int) $request->input('picklist_id', 0);

        try {
            $movementItems = $this->getMovementItems($warehouseId, $picklistId);

            return $movementItems->toArray();
        } catch (\Exception $e) {
            Log::error('Error fetching item detail: ' . $e->getMessage());

            return [];
        }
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
                ->where('movementcode', 'PA')
                ->where('warehouse_id', $warehouseId)
                ->where('picklist_id', $id)
                ->orderBy('locationto', 'asc')
                ->get();

            return Inertia::render('WMS/inbound/put-away-picklist/Print', [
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

    public function store(Request $request)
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
                    'movementcode' => $header['movementcode'] ?? 'PA',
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

            Audit::create([
                'user_type' => get_class($user),
                'user_id' => $user->id,
                'event' => $header['id'] ? 'update' : 'create',
                'auditable_type' => 'PutAwayPicklist',
                'auditable_id' => $picklistId,
                'old_values' => $header['id'] ? json_encode($header) : null,
                'new_values' => json_encode($header),
                'url' => request()->fullUrl(),
                'user_agent' => request()->userAgent(),
                'ip_address' => $request->ip(),
            ]);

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
                'total_unitweight',
                DB::raw('transactionno as receiptno'),
                'lotnum',
                'manufacturingdate',
                'expirydate',
                DB::raw('CAST(moveqty AS UNSIGNED) as moveqty'),
                DB::raw('inventory_status as inventorystatus'),
                'locationfrom_code',
                'locationfrom_type',
                DB::raw('locationto_code as locationto'),
                DB::raw('locationto_type as locationtotype'),
                'referenceno',
                DB::raw('(SELECT wl.locationgroup FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) as locationgroup'),
                DB::raw("CASE WHEN (SELECT wl.isoverflow FROM wm_location wl WHERE wl.loccode = view_wm_movementpending.locationfrom_code LIMIT 1) = 1 THEN 'Yes' ELSE 'No' END as isoverflow"),
                DB::raw('supcusname as supname'),
                DB::raw('transactiondate as receiptdate')
            )
            ->where('movementcode', 'PA')
            ->where('warehouse_id', $warehouseId)
            ->whereIn('picklist_id', [$picklistId, 0])
            ->get();
    }

    public function printcount(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;
        $picklistId = $request->input('picklist_id');

        if (!$picklistId) {
            return response()->json(['error' => 'Picklist ID is required'], 400);
        }

        $printCount = DB::table('wm_picklist')
            ->where('id', $picklistId)
            ->where('warehouse_id', $warehouseId)
            ->value('printcount');

        if ($printCount === null) {
            return response()->json(['error' => 'Picklist not found'], 404);
        }

        return response()->json(['printcount' => $printCount]);
    }
}
