<?php

namespace App\Http\Controllers\WMS;

use App\Http\Controllers\Controller;
use App\Models\Wms\Warehouse;
use App\Models\Wms\WmUserWarehouse;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;

class WarehouseController extends Controller
{
    /**
     * Display the warehouse index page.
     */
    public function index()
    {
        $warehouses = WmWarehouse::all();
        return Inertia::render('WMS/Warehouses/Index', [
            'warehouses' => $warehouses
        ]);
    }

    /**
     * Get all warehouses as JSON (API endpoint).
     */
    public function getAll(): JsonResponse
    {
        $warehouses = WmWarehouse::all();
        return response()->json($warehouses);
    }

    /**
     * Display the create warehouse page.
     */
    public function create()
    {
        return Inertia::render('WMS/Warehouses/Create');
    }

    /**
     * Store a newly created warehouse.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:20|unique:wm_warehouse,code',
            'description' => 'required|string|max:255',
            'isactive' => 'boolean'
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        $warehouse = WmWarehouse::create([
            'code' => $request->code,
            'description' => $request->description,
            'isactive' => $request->isactive ?? true,
            'createdby' => auth()->user()->name ?? 'system',
            'createdate' => now(),
            'updatedate' => now()
        ]);

        if ($request->expectsJson()) {
            return response()->json($warehouse, 201);
        }

        return redirect()->route('wms.warehouses.index')->with('success', 'Warehouse created successfully');
    }

    /**
     * Display the specified warehouse.
     */
    public function show($id)
    {
        $warehouse = WmWarehouse::find($id);

        if (!$warehouse) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Warehouse not found'], 404);
            }
            abort(404);
        }

        if (request()->expectsJson()) {
            return response()->json($warehouse);
        }

        return Inertia::render('WMS/Warehouses/Show', [
            'warehouse' => $warehouse
        ]);
    }

    /**
     * Display the edit warehouse page.
     */
    public function edit($id)
    {
        $warehouse = WmWarehouse::find($id);

        if (!$warehouse) {
            abort(404);
        }

        return Inertia::render('WMS/Warehouses/Edit', [
            'warehouse' => $warehouse
        ]);
    }

    /**
     * Update the specified warehouse.
     */
    public function update(Request $request, $id)
    {
        $warehouse = WmWarehouse::find($id);

        if (!$warehouse) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Warehouse not found'], 404);
            }
            abort(404);
        }

        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:20|unique:wm_warehouse,code,' . $id,
            'description' => 'required|string|max:255',
            'isactive' => 'boolean'
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        $warehouse->update([
            'code' => $request->code,
            'description' => $request->description,
            'isactive' => $request->isactive ?? $warehouse->isactive,
            'updatedby' => auth()->user()->name ?? 'system',
            'updatedate' => now()
        ]);

        if ($request->expectsJson()) {
            return response()->json($warehouse);
        }

        return redirect()->route('wms.warehouses.index')->with('success', 'Warehouse updated successfully');
    }

    /**
     * Remove the specified warehouse.
     */
    public function destroy($id)
    {
        $warehouse = WmWarehouse::find($id);

        if (!$warehouse) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Warehouse not found'], 404);
            }
            abort(404);
        }

        $warehouse->delete();

        if (request()->expectsJson()) {
            return response()->json(['message' => 'Warehouse deleted successfully']);
        }

        return redirect()->route('wms.warehouses.index')->with('success', 'Warehouse deleted successfully');
    }

    /**
     * Check user warehouses after login and return appropriate response
     */
    public function checkUserWarehouses(): JsonResponse
    {
        $userId = Auth::id();

        // Get active warehouses for the user
        $userWarehouses = WmUserWarehouse::with('warehouse')
            ->where('user_id', $userId)
            ->where('status', 'A')
            ->get();

        if ($userWarehouses->isEmpty()) {
            return response()->json([
                'status' => 'no_warehouse',
                'message' => 'No active warehouses assigned to user'
            ]);
        }

        if ($userWarehouses->count() === 1) {
            // Single warehouse - auto-select and store in session
            $warehouse = $userWarehouses->first()->warehouse;

            Session::put('warehouse_id', $warehouse->id);
            Session::put('warehouse_code', $warehouse->code);
            Session::put('warehouse_description', $warehouse->description);

            return response()->json([
                'status' => 'single_warehouse',
                'warehouse' => [
                    'id' => $warehouse->id,
                    'code' => $warehouse->code,
                    'description' => $warehouse->description
                ]
            ]);
        }

        // Multiple warehouses - return list for modal selection
        $warehouses = $userWarehouses->map(function ($userWarehouse) {
            return [
                'id' => $userWarehouse->warehouse->id,
                'code' => $userWarehouse->warehouse->code,
                'description' => $userWarehouse->warehouse->description
            ];
        });

        return response()->json([
            'status' => 'multiple_warehouses',
            'warehouses' => $warehouses
        ]);
    }

    /**
     * Set selected warehouse in session
     */
    public function selectWarehouse(Request $request)
    {
        $request->validate([
            'warehouse_id' => 'required|integer|exists:wm_warehouse,id'
        ]);

        $userId = Auth::id();
        $warehouseId = $request->warehouse_id;

        // Verify user has access to this warehouse
        $userWarehouse = WmUserWarehouse::where('user_id', $userId)
            ->where('warehouse_id', $warehouseId)
            ->where('status', 'A')
            ->first();

        if (!$userWarehouse) {
            return response()->json([
                'status' => 'error',
                'message' => 'User does not have access to this warehouse'
            ], 403);
        }

        $warehouse = WmWarehouse::find($warehouseId);

        // Store warehouse info in session
        Session::put('warehouse_id', $warehouse->id);
        Session::put('warehouse_code', $warehouse->code);
        Session::put('warehouse_description', $warehouse->description);

        $user = Auth::user();
        if ($user) {
            $user->warehouse_id = $warehouse->id;
            $user->save();
        }

        return redirect()->route('wms.dashboard')->with([
            'status' => 'success',
            'warehouse' => [
                'id' => $warehouse->id,
                'code' => $warehouse->code,
                'description' => $warehouse->description
            ]
        ]);
    }

    /**
     * Get current warehouse from session
     */
    public function getCurrentWarehouse(): JsonResponse
    {
        $warehouseId = Session::get('warehouse_id');
        $warehouseCode = Session::get('warehouse_code');
        $warehouseDescription = Session::get('warehouse_description');

        if (!$warehouseId) {
            return response()->json([
                'status' => 'no_warehouse',
                'message' => 'No warehouse selected'
            ]);
        }

        return response()->json([
            'status' => 'success',
            'warehouse' => [
                'id' => $warehouseId,
                'code' => $warehouseCode,
                'description' => $warehouseDescription
            ]
        ]);
    }

    /**
     * Get user warehouses for dropdown/modal
     */
    public function getUserWarehouses(): JsonResponse
    {
        $userId = Auth::id();

        $userWarehouses = WmUserWarehouse::with('warehouse')
            ->where('user_id', $userId)
            ->where('status', 'A')
            ->get();

        $warehouses = $userWarehouses->map(function ($userWarehouse) {
            return [
                'id' => $userWarehouse->warehouse->id,
                'code' => $userWarehouse->warehouse->code,
                'description' => $userWarehouse->warehouse->description
            ];
        });

        return response()->json([
            'status' => 'success',
            'warehouses' => $warehouses
        ]);
    }
    /**
 * Get warehouse settings
 */
public function getSettings($id)
{
    $warehouse = WmWarehouse::find($id);

    if (!$warehouse) {
        return response()->json(['message' => 'Warehouse not found'], 404);
    }

    $settings = $warehouse->settings()->orderBy('groupcode')->orderBy('code')->get();

    return response()->json([
        'settings' => $settings
    ]);
}

/**
 * Update warehouse setting
 */
public function updateSetting(Request $request, $warehouseId, $settingId)
{
    $warehouse = WmWarehouse::find($warehouseId);

    if (!$warehouse) {
        return response()->json(['message' => 'Warehouse not found'], 404);
    }

    $setting = $warehouse->settings()->find($settingId);

    if (!$setting) {
        return response()->json(['message' => 'Setting not found'], 404);
    }

    $request->validate([
        'settingvalue' => 'nullable|string|max:255'
    ]);

    $setting->update([
        'settingvalue' => $request->settingvalue,
        'updatedby' => auth()->user()->name ?? 'system',
        'updatedate' => now()
    ]);

    return response()->json([
        'message' => 'Setting updated successfully',
        'setting' => $setting
    ]);
}
}
