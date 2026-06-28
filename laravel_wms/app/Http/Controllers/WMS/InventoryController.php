<?php

namespace App\Http\Controllers\WMS;

use App\Http\Controllers\Controller;
use App\Models\Wms\WmInventory;
use App\Models\Wms\WmWarehouse;
use App\Models\Wms\WmLocation;
use App\Models\Wms\WmItemmaster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

class InventoryController extends Controller
{
    /**
     * Display a listing of the inventory.
     */
    public function index(Request $request): Response
    {
        $query = WmInventory::with(['warehouse', 'location', 'itemMaster', 'receiptDetail']);

        // Apply search filter
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->whereHas('itemMaster', function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            })->orWhere('lotnum', 'like', "%{$search}%");
        }

        // Apply warehouse filter
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->get('warehouse_id'));
        }

        // Apply location filter
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->get('location_id'));
        }

        // Apply item filter
        if ($request->filled('itemmaster_id')) {
            $query->where('itemmaster_id', $request->get('itemmaster_id'));
        }

        // Apply status filter
        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        // Apply quantity filter (show only items with stock)
        if ($request->filled('has_stock') && $request->get('has_stock')) {
            $query->where('quantity', '>', 0);
        }

        $inventory = $query->orderBy('createdate', 'desc')
            ->paginate(10)
            ->withQueryString();

        $warehouses = WmWarehouse::where('isactive', 1)
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get();

        return Inertia::render('WMS/Inventory/Index', [
            'inventory' => $inventory,
            'warehouses' => $warehouses,
            'filters' => $request->only(['search', 'warehouse_id', 'location_id', 'itemmaster_id', 'status', 'has_stock']),
        ]);
    }

    /**
     * Show the form for creating a new inventory record.
     */
    public function create(): Response
    {
        $warehouses = WmWarehouse::where('isactive', 1)
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get();

        return Inertia::render('WMS/Inventory/Create', [
            'warehouses' => $warehouses,
        ]);
    }

    /**
     * Store a newly created inventory record in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:wm_warehouse,id',
            'location_id' => 'required|exists:wm_location,id',
            'itemmaster_id' => 'required|exists:wm_itemmaster,id',
            'receiptdetail_id' => 'nullable|exists:wm_receiptdetail,id',
            'quantity' => 'required|numeric|min:0',
            'quantityuom' => 'nullable|string|max:10',
            'prioritydate' => 'nullable|date',
            'expirydate' => 'nullable|date',
            'manufacturingdate' => 'nullable|date',
            'lotnum' => 'nullable|string|max:50',
            'recordsource' => 'nullable|string|max:50',
            'status' => 'nullable|string|max:20',
            'quantityposted' => 'nullable|numeric|min:0',
            'cyclecountqty' => 'nullable|numeric|min:0',
        ]);

        $validated['createdby'] = auth()->user()->username ?? 'system';
        $validated['createdate'] = now();

        WmInventory::create($validated);

        return redirect()->route('wms.inventory.index')
            ->with('success', 'Inventory record created successfully.');
    }

    /**
     * Display the specified inventory record.
     */
    public function show(WmInventory $inventory): Response
    {
        $inventory->load([
            'warehouse',
            'location',
            'itemMaster',
            'receiptDetail',
            'movements'
        ]);

        return Inertia::render('WMS/Inventory/Show', [
            'inventory' => $inventory,
        ]);
    }

    /**
     * Show the form for editing the specified inventory record.
     */
    public function edit(WmInventory $inventory): Response
    {
        $warehouses = WmWarehouse::where('isactive', 1)
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get();

        $locations = WmLocation::where('warehouse_id', $inventory->warehouse_id)
            ->where('isactive', 1)
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get();

        return Inertia::render('WMS/Inventory/Edit', [
            'inventory' => $inventory,
            'warehouses' => $warehouses,
            'locations' => $locations,
        ]);
    }

    /**
     * Update the specified inventory record in storage.
     */
    public function update(Request $request, WmInventory $inventory): RedirectResponse
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:wm_warehouse,id',
            'location_id' => 'required|exists:wm_location,id',
            'itemmaster_id' => 'required|exists:wm_itemmaster,id',
            'receiptdetail_id' => 'nullable|exists:wm_receiptdetail,id',
            'quantity' => 'required|numeric|min:0',
            'quantityuom' => 'nullable|string|max:10',
            'prioritydate' => 'nullable|date',
            'expirydate' => 'nullable|date',
            'manufacturingdate' => 'nullable|date',
            'lotnum' => 'nullable|string|max:50',
            'recordsource' => 'nullable|string|max:50',
            'status' => 'nullable|string|max:20',
            'quantityposted' => 'nullable|numeric|min:0',
            'cyclecountqty' => 'nullable|numeric|min:0',
        ]);

        $validated['updatedby'] = auth()->user()->username ?? 'system';
        $validated['updatedate'] = now();

        $inventory->update($validated);

        return redirect()->route('wms.inventory.index')
            ->with('success', 'Inventory record updated successfully.');
    }

    /**
     * Remove the specified inventory record from storage.
     */
    public function destroy(WmInventory $inventory): RedirectResponse
    {
        // Check if inventory has related movements
        if ($inventory->movements()->exists()) {
            return redirect()->back()
                ->with('error', 'Cannot delete inventory record with existing movements.');
        }

        $inventory->delete();

        return redirect()->route('wms.inventory.index')
            ->with('success', 'Inventory record deleted successfully.');
    }

    /**
     * Get inventory summary by warehouse
     */
    public function summary(Request $request): Response
    {
        $warehouseId = $request->get('warehouse_id');

        $query = WmInventory::with(['itemMaster', 'location'])
            ->select([
                'itemmaster_id',
                'warehouse_id',
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('COUNT(*) as location_count'),
                DB::raw('MIN(expirydate) as earliest_expiry'),
                DB::raw('MAX(createdate) as last_received')
            ])
            ->groupBy(['itemmaster_id', 'warehouse_id'])
            ->having('total_quantity', '>', 0);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $summary = $query->paginate(20);

        $warehouses = WmWarehouse::where('isactive', 1)
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get();

        return Inertia::render('WMS/Inventory/Summary', [
            'summary' => $summary,
            'warehouses' => $warehouses,
            'selectedWarehouse' => $warehouseId,
        ]);
    }

    /**
     * Perform cycle count adjustment
     */
    public function cycleCount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'inventory_id' => 'required|exists:wm_inventory,id',
            'counted_quantity' => 'required|numeric|min:0',
            'remarks' => 'nullable|string|max:255',
        ]);

        $inventory = WmInventory::findOrFail($validated['inventory_id']);

        $oldQuantity = $inventory->quantity;
        $newQuantity = $validated['counted_quantity'];
        $variance = $newQuantity - $oldQuantity;

        DB::transaction(function () use ($inventory, $validated, $variance) {
            // Update inventory quantity
            $inventory->update([
                'cyclecountqty' => $validated['counted_quantity'],
                'quantity' => $validated['counted_quantity'],
                'updatedby' => auth()->user()->username ?? 'system',
                'updatedate' => now(),
            ]);

            // Create movement record for the adjustment
            if ($variance != 0) {
                $inventory->movements()->create([
                    'warehouse_id' => $inventory->warehouse_id,
                    'receiptdetail_id' => $inventory->receiptdetail_id,
                    'location_id' => $inventory->location_id,
                    'movementcode' => 'CYCLE_COUNT',
                    'moveqty' => abs($variance),
                    'moveuom' => $inventory->quantityuom,
                    'moveupdatetime' => now(),
                    'movedby' => auth()->user()->username ?? 'system',
                    'status' => 'COMPLETED',
                    'processingtype' => $variance > 0 ? 'ADJUSTMENT_IN' : 'ADJUSTMENT_OUT',
                ]);
            }
        });

        return redirect()->back()
            ->with('success', 'Cycle count completed successfully.');
    }
}
