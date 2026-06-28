<?php

namespace App\Http\Controllers\WMS\Outbound;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Models\Wms\WmMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use Illuminate\Support\Facades\Auth;

class CancelIssuanceAllocationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            return response()->json(['error' => 'warehouse_id is required'], 400);
        }

        try {
            $allocate = WmMovement::with([
                'issuanceDetail.issuanceHeader',
                'issuanceDetail.itemMaster',
                'locationTo'
            ])
                ->where('warehouse_id', $warehouseId)
                ->where('movementcode', 'SI')
                ->where(function ($query) {
                    $query->whereNull('picklist_id')
                          ->orWhere('picklist_id', 0);
                })
                ->get()
                ->map(function ($movement) {
                    $detail = $movement->issuanceDetail;
                    $header = $detail->issuanceHeader ?? null;
                    $item = $detail->itemMaster ?? null;
                    $location = $movement->locationTo;

                    return [
                        'warehouse_id' => $movement->warehouse_id,
                        'id' => $movement->id,
                        'is_id' => $movement->issuancedetail_id,
                        'locationto_id' => $movement->locationto_id,
                        'issuanceno' => $header->issuanceno ?? $movement->issuanceno,
                        'itemcode' => $item->itemcode ?? null,
                        'description' => $item->description ?? null,
                        'qtyorder' => (float) ($detail->qtyordered ?? 0),
                        'qtyconfirmed' => (float) $movement->moveqty,
                        'moveuom' => $movement->moveuom,
                        'lotnum' => $movement->lotnum,
                        'expirydate' => $movement->expirydate,
                        'manufacturingdate' => $movement->manufacturingdate,
                        'inventorystatus' => $movement->inventorystatus,
                        'createdby' => $movement->createdby,
                        'created_at' => $movement->created_at,
                        'loccode' => $location->loccode ?? null,
                        'locationtype' => $location->locationtype ?? null,
                        'is_Date' => $header->created_at ?? null,
                        'type' => $header->referenceno ?? null,
                        'cusname' => $header->cusname ?? null
                    ];
                });

           return Inertia::render('WMS/outbound/cancel-issuance-allocation/index', [
                'data' => $allocate,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Internal server error'], 500);
        }


    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('WMS/outbound/cancel-issuance-allocation/Manage');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'allocation_id' => 'required|integer',
            'cancel_reason' => 'required|string|max:255',
            'cancelled_quantity' => 'required|numeric|min:0.01',
        ]);

        // Cancel allocation logic here
        // Process cancellation and update inventory

        return redirect()->route('wms.cancel-issuance-allocation.index');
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

        return Inertia::render('WMS/outbound/cancel-issuance-allocation/Manage', [
            'cancellation' => []
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        // Placeholder for single delete if needed
        return redirect()->route('wms.outbound.cancel-issuance-allocation.index');
    }

    /**
     * Remove multiple resources from storage.
     */
    public function batchDestroy(Request $request)
    {
         $warehouseId = $request->input('warehouse_id');
    $ids = $request->input('ids');

    if (!$warehouseId || $warehouseId <= 0) {
        return redirect()->back()->with('error', 'Valid warehouse ID is required');
    }

    if (!$ids || !is_array($ids) || empty($ids)) {
        return redirect()->back()->with('error', 'Please provide batch IDs');
    }

    if (collect($ids)->contains(function ($id) {
        return $id <= 0;
    })) {
        return redirect()->back()->with('error', 'All batch IDs must be positive numbers');
    }

    try {
        $deletedCount = WmMovement::where('warehouse_id', $warehouseId)
            ->whereIn('id', $ids)
            ->delete();

        Audit::create([
            'user_type' => get_class($request->user()),
            'user_id' => $request->user()->id ?? null,
            'event' => 'delete',
            'auditable_type' => WmMovement::class,
            'auditable_id' => null,
            'old_values' => null,
            'url' => request()->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'new_values' => ['deleted_count' => $deletedCount],
        ]);

        if ($deletedCount > 0) {
            return redirect()->back()->with('success', "$deletedCount batch(es) deleted successfully");
        } else {
            return redirect()->back()->with('error', 'No matching batches found');
        }
    } catch (\Exception $e) {
        Log::error('Error deleting batches: ' . $e->getMessage());
        return redirect()->back()->with('error', 'Internal server error');
    }

    }

    /**
     * Get allocated items that can be cancelled
     */
    public function getAllocatedItems()
    {
        // $allocations = InventoryAllocation::where('status', 'ALLOCATED')
        //     ->with(['issuanceRequest', 'item'])
        //     ->get();

        return response()->json([]);
    }
}
