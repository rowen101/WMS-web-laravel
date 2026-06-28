<?php

namespace App\Http\Controllers\WMS\system_management;

use App\Http\Controllers\Controller;
use App\Models\Wms\WmWarehouse;
use App\Http\Requests\WMS\WarehouseStoreRequest;
use App\Http\Requests\WMS\WarehouseUpdateRequest;
use App\Models\Core\Audit;
use App\Models\Wms\WmUserWarehouse;
use Illuminate\Http\Request;
use Inertia\Inertia;


class WmWarehouseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data = WmWarehouse::orderBy('code')->get();
        return Inertia::render('WMS/system-admin/warehouse/index', [
            'masterlist' => $data
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('Admin/CoreBranch/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(WarehouseStoreRequest $request)
    {
        $data = $request->validated();
        $warehouse = WmWarehouse::create([
            'code' => $data['code'],
            'description' => $data['description'],
            'isactive' => $data['isactive'] ?? true,
            'createdby' => auth()->user()->name ?? 'system',
            'created_at' => now(),
        ]);

        Audit::create([
            'user_type' => get_class($request->user()),
            'user_id' => $request->user()->id ?? null,
            'event' => 'create',
            'auditable_type' => WmWarehouse::class,
            'auditable_id' => $warehouse->id,
            'new_values' => $warehouse->toJson(),
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return redirect()->route('wms.warehouses.index')->with('success', 'Warehouse created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show($id) {}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id) {}

    /**
     * Update the specified resource in storage.
     */
    public function update(WarehouseUpdateRequest $request, $id)
    {
        $warehouse = WmWarehouse::findOrFail($id);
        $data = $request->validated();
        $warehouse->update([
            'code' => $data['code'],
            'description' => $data['description'],
            'isactive' => $data['isactive'] ?? $warehouse->isactive,
            'updatedby' => auth()->user()->name ?? 'system',
            'updated_at' => now(),
        ]);

        Audit::create([
            'user_type' => get_class($request->user()),
            'user_id' => $request->user()->id ?? null,
            'event' => 'update',
            'auditable_type' => WmWarehouse::class,
            'auditable_id' => $warehouse->id,
            'old_values' => $warehouse->getOriginal(),
            'new_values' => $warehouse->toArray(),
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return redirect()->route('wms.warehouses.index')->with('success', 'Warehouse updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            // Find the warehouse
            $warehouse = WmWarehouse::findOrFail($id);

            // Check if the warehouse is used in WmUserWarehouse
            $hasUserWarehouse = WmUserWarehouse::where('warehouse_id', $id)->exists();

            if ($hasUserWarehouse) {
                return redirect()->back()->with('error', 'Cannot delete warehouse. It is used by user warehouse records.');
            }

            // Check if the warehouse is used in wm_inventory
            $hasInventory = \App\Models\Wms\WmInventory::where('warehouse_id', $id)->exists();

            if ($hasInventory) {
                return redirect()->back()->with('error', 'Cannot delete warehouse. It has inventory records.');
            }

            // Store warehouse data for audit before deletion
            $warehouseData = $warehouse->toArray();

            // Delete warehouse settings
            \App\Models\Wms\WmWarehouseSetting::where('warehouse_id', $id)->delete();

            // Delete the warehouse
            $warehouse->delete();

            // Create audit log
            Audit::create([
                'user_type' => get_class(request()->user()),
                'user_id' => request()->user()->id ?? null,
                'event' => 'delete',
                'auditable_type' => WmWarehouse::class,
                'auditable_id' => $id,
                'old_values' => json_encode($warehouseData),
                'new_values' => null,
                'url' => request()->fullUrl(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return redirect()->back()->with('success', 'Warehouse and its settings deleted successfully.');
        } catch (\Exception $e) {
            \Log::error('Warehouse deletion error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to delete warehouse: ' . $e->getMessage());
        }
    }
    /**
     * Get active branches for dropdown
     */
    public function getActiveBranches()
    {
        $warehouses = WmWarehouse::where('isactive', true)
            ->select('id', 'description', 'code')
            ->get();

        return response()->json($warehouses);
    }

    /**
     * Toggle branch status
     */
    public function toggleStatus($id)
    {
        $warehouse = WmWarehouse::findOrFail($id);

        $warehouse->isactive = !$warehouse->isactive;
        $warehouse->save();

        Audit::create([
            'user_type' => get_class(request()->user()),
            'user_id' => request()->user()->id ?? null,
            'event' => 'update',
            'auditable_type' => WmWarehouse::class,
            'auditable_id' => $warehouse->id,
            'old_values' => $warehouse->getOriginal(),
            'new_values' => $warehouse->toArray(),
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return response()->json(['message' => 'Warehouse status updated successfully.', 'isactive' => $warehouse->isactive]);
    }

    /**
     * Get branch statistics
     */
    public function getStatistics($id)
    {
        $warehouse = WmWarehouse::with(['users'])->findOrFail($id);

        $statistics = [
            'total_users' => $warehouse->users()->count(),
            'active_users' => $warehouse->users()->where('isactive', true)->count(),
            'inactive_users' => $warehouse->users()->where('isactive', false)->count(),
        ];

        return response()->json($statistics);
    }

   public function getSettings($id)
{
    $warehouse = WmWarehouse::findOrFail($id);

    // Define default settings structure with 7-digit pattern
    $defaultSettings = [
        'dispatch' => ['number' => '0000000', 'prefix' => 'DP'],
        'issuance' => ['number' => '0000000', 'prefix' => 'IS'],
        'label' => ['number' => '0000000', 'prefix' => 'BL'],
        'purchaseOrder' => ['number' => '0000000', 'prefix' => 'PO'],
        'receipt' => ['number' => '0000000', 'prefix' => 'RR']
    ];

    // Get saved settings from database
    $savedSettings = \App\Models\Wms\WmWarehouseSetting::where('warehouse_id', $id)->get();

    if ($savedSettings->isEmpty()) {
        return response()->json($defaultSettings);
    }

    // Merge saved settings with defaults
    $settings = $defaultSettings;
    foreach ($savedSettings as $setting) {
        $groupKey = strtolower($setting->groupcode);
        if (isset($settings[$groupKey])) {
            $settings[$groupKey][$setting->code] = $setting->settingvalue;
        }
    }

    return response()->json($settings);
}

    /**
     * Save or update warehouse settings
     */
   public function saveSettings(Request $request, $id)
{
    try {
        $warehouse = WmWarehouse::findOrFail($id);
        $settings = $request->all();

        // Define setting groups and their fields
        $settingGroups = [
            'dispatch' => ['number', 'prefix'],
            'issuance' => ['number', 'prefix'],
            'label' => ['number', 'prefix'],
            'purchaseOrder' => ['number', 'prefix'],
            'receipt' => ['number', 'prefix']
        ];

        foreach ($settingGroups as $group => $fields) {
            if (isset($settings[$group])) {
                foreach ($fields as $field) {
                    if (isset($settings[$group][$field])) {
                        // Update or create setting
                        \App\Models\Wms\WmWarehouseSetting::updateOrCreate(
                            [
                                'warehouse_id' => $id,
                                'groupcode' => strtoupper($group),
                                'code' => $field
                            ],
                            [
                                'settingvalue' => $settings[$group][$field],
                                'description' => ucfirst($field) . ' for ' . ucfirst($group),
                                'valuedatatype' => 'STRING',
                                'updatedby' => auth()->user()->name ?? 'system',
                                'updated_at' => now(),
                                'createdby' => auth()->user()->name ?? 'system'
                            ]
                        );
                    }
                }
            }
        }

        // Create audit log
        \App\Models\Core\Audit::create([
            'user_type' => get_class($request->user()),
            'user_id' => $request->user()->id ?? null,
            'event' => 'update',
            'auditable_type' => \App\Models\Wms\WmWarehouseSetting::class,
            'auditable_id' => $id,
            'new_values' => json_encode($settings),
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return response()->json(['message' => 'Settings saved successfully']);

    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
}

    /**
     * Get the latest created warehouse
     */
  public function getLatestWarehouse()
    {
        $warehouse = WmWarehouse::orderBy('id', 'desc')->first();
        return response()->json($warehouse);
    }
}
