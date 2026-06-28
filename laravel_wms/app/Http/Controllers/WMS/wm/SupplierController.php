<?php

namespace App\Http\Controllers\WMS\wm;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use App\Models\Wms\WmReceiptheader;
use App\Models\Wms\WmSupplier;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SupplierController extends Controller
{
    /**
     * Get active suppliers for dropdown/selection.
     */
    public function getActiveSuppliers(): JsonResponse
    {
        $suppliers = WmSupplier::where('isactive', 1)
            ->select('id', 'supcode', 'supname')
            ->orderBy('supcode')
            ->get();

        return response()->json($suppliers);
    }

    /**
     * Display a listing of the suppliers.
     */
    public function index()
    {
        $data = WmSupplier::orderBy('supcode')->get();

        return Inertia::render('WMS/wm/supplier/index', [
            'data' => $data
        ]);
    }

    /**
     * Show the form for creating a new supplier.
     */
    public function create()
    {

    }

    /**
     * Store a newly created supplier in storage.
     */
    public function store(Request $request): RedirectResponse
    {
         $validated = $request->validate([
            'supcode' => 'required|string|max:50|unique:wm_supplier,supcode',
            'supname' => 'required|string|max:100',
            'isactive' => 'boolean'
        ]);

        $supplier = WmSupplier::create($validated);

        // Log audit
        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'create',
            'auditable_type' => WmSupplier::class,
            'auditable_id' => $supplier->id,
            'old_values' => null,
            'new_values' => $supplier->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()
            ->route('wms.wm.suppliers.index')
            ->with('success', 'Supplier created successfully.');
    }

    /**
     * Display the specified supplier.
     */
    public function show(WmSupplier $supplier): Response
    {
        $supplier->load(['warehouse', 'poHeaders', 'receiptHeaders']);

        return Inertia::render('WMS/warehouse-management/supplier/index', [
            'supplier' => $supplier,
        ]);
    }

    /**
     * Show the form for editing the specified supplier.
     */
    public function edit(WmSupplier $supplier)
    {

    }

    /**
     * Update the specified supplier in storage.
     */
    public function update(Request $request, $id)
    {
         $request->validate([
            'supcode' => 'required|string|max:50|unique:wm_supplier,supcode,' . $id,
            'supname' => 'required|string|max:100',
            'isactive' => 'boolean'
        ]);

        $supplier = WmSupplier::findOrFail($id);
        $supplier->update($request->all());

        // Log audit
        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'update',
            'auditable_type' => WmSupplier::class,
            'auditable_id' => $supplier->id,
            'old_values' => $supplier->getOriginal(),
            'new_values' => $supplier->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('wms.wm.suppliers.index')
            ->with('success', 'Supplier updated successfully.');
    }

    /**
     * Remove the specified supplier from storage.
     */
    public function destroy($id)
    {

        $hasDroptrips = WmReceiptheader::where('supplier_id', $id)->exists();
        if ($hasDroptrips) {
            return response()->json(['message' => 'Cannot delete supplier it use by another record.'], 422);
        }

        $supplier = WmSupplier::findOrFail($id);
        $supplier->delete();

        // Log audit
        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'delete',
            'auditable_type' => WmSupplier::class,
            'auditable_id' => $supplier->id,
            'old_values' => $supplier->toArray(),
            'new_values' => null,
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('wms.wm.suppliers.index')
            ->with('success', 'Supplier deleted successfully.');
    }


}
