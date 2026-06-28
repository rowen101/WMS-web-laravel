<?php

namespace App\Http\Controllers\WMS\system_management;
use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use App\Models\Core\User;
use App\Models\Wms\WmUserWarehouse;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class UserWarehouseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
         $data = User::with('warehouses')
            ->orderBy('name')
            ->get()
            ->append(['creator']);

        return Inertia::render('WMS/system-admin/user-warehouse-access/index', [
            'masterlist' => $data,


        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Get warehouses a user has access to using wm_userwarehouse and wm_warehouse tables
     */
    public function getUserWarehouses(string $userId)
{
    try {
        // Ensure user exists
        $user = User::findOrFail($userId);

        // Fetch all active warehouses with access indicator
        $warehouses = WmWarehouse::select([
                'wm_warehouse.id',
                'wm_warehouse.code',
                'wm_warehouse.description',
                'wm_warehouse.isactive',
                DB::raw('IF(wm_userwarehouse.warehouse_id IS NOT NULL AND wm_userwarehouse.status = "A", 1, 0) as hasAccess')
            ])
            ->leftJoin('wm_userwarehouse', function ($join) use ($userId) {
                $join->on('wm_warehouse.id', '=', 'wm_userwarehouse.warehouse_id')
                    ->where('wm_userwarehouse.user_id', '=', $userId)
                    ->where('wm_userwarehouse.status', '=', 'A');
            })
            ->where('wm_warehouse.isactive', 1)
            ->orderBy('wm_warehouse.code', 'ASC')
            ->get();

        return response()->json([
            'user_id' => (int)$userId,
            'count' => $warehouses->count(),
            'warehouses' => $warehouses,
        ], 200);
    } catch (\Exception $e) {
        return response()->json(['error' => 'User not found or query failed', 'message' => $e->getMessage()], 404);
    }
}


    /**
     * Update user warehouse access by setting selected warehouses to Active (A)
     * and marking others Inactive (I)
     */
    public function updateWarehouseAccess(Request $request, string $userId)
    {
        try {
            $user = User::findOrFail($userId);

            $data = $request->validate([
                'warehouse_ids' => 'array',
                'warehouse_ids.*' => 'integer|exists:wm_warehouse,id',
            ]);

            $selected = $data['warehouse_ids'] ?? [];

            // Mark non-selected as Inactive
            WmUserWarehouse::where('user_id', $userId)
                ->whereNotIn('warehouse_id', $selected)
                ->update([
                    'status' => 'I',
                    'updated_at' => now(),
                ]);

            // Upsert selected as Active (ensure uuid is set on create)
            foreach ($selected as $wid) {
                WmUserWarehouse::updateOrCreate(
                    ['user_id' => $userId, 'warehouse_id' => $wid],
                    [
                        'uuid' => Str::uuid(),
                        'status' => 'A',
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }

            // Return the refreshed options
            $assignedIds = WmUserWarehouse::where('user_id', $userId)
                ->where('status', 'A')
                ->pluck('warehouse_id')
                ->toArray();

            $warehouses = WmWarehouse::select('id', 'code', 'description', 'isactive')
                ->where('isactive', true)
                ->orderBy('code')
                ->get()
                ->map(function ($w) use ($assignedIds) {
                    return [
                        'id' => $w->id,
                        'code' => $w->code,
                        'description' => $w->description,
                        'assigned' => in_array($w->id, $assignedIds),
                    ];
                });

                Audit::create([
                    'user_type' => get_class(request()->user()),
                    'user_id' => Auth::id(),
                    'event' => 'update',
                    'auditable_type' => WmUserWarehouse::class,
                    'auditable_id' => null,
                    'old_values' => null,
                    'new_values' => json_encode($data),
                    'url' => request()->fullUrl(),
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]);

            return redirect()->route('wms.user-warehouse-access.index')
            ->with('success', 'User warehouse access updated successfully.');
        } catch (\Exception $e) {
            return response()->json(['error' => 'Update failed', 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
