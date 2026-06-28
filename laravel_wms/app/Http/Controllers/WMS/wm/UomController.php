<?php

namespace App\Http\Controllers\WMS\wm;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use App\Models\Wms\WmReceiptdetail;
use App\Models\Wms\WmReceiptheader;
use App\Models\Wms\WmUnitofmeasure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;


class UomController extends Controller
{
    /**
     * Display a listing of the unit of measures.
     */
    public function index(): Response
    {
        $data = WmUnitofmeasure::orderBy('shortname')->get();

        return Inertia::render('WMS/wm/uom/index', [
            'data' => $data
        ]);
    }

    /**
     * Show the form for creating a new unit of measure.
     */
    public function create(): Response
    {
        return Inertia::render('WMS/wm/uom/index');
    }

    /**
     * Store a newly created unit of measure in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shortname' => 'required|string|max:20|unique:wm_unitofmeasure,shortname',
            'longname' => 'required|string|max:50',
            'uomtype' => 'required|string|max:20',
            'isactive' => 'boolean',
        ]);

        WmUnitofmeasure::create($validated);

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'create',
            'auditable_type' => WmUnitofmeasure::class,
            'auditable_id' => WmUnitofmeasure::latest()->first()->id,
            'old_values' => null,
            'new_values' => WmUnitofmeasure::latest()->first()->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('wms.wm.uom.index')
            ->with('success', 'Unit of Measure created successfully.');
    }

    /**
     * Display the specified unit of measure.
     */
    public function show(WmUnitofmeasure $uom): Response
    {
        return Inertia::render('WMS/wm/uom/index', [
            'uom' => $uom,
        ]);
    }

    /**
     * Show the form for editing the specified unit of measure.
     */
    public function edit(WmUnitofmeasure $uom): Response
    {
        return Inertia::render('WMS/wm/uom/index', [
            'uom' => $uom,
        ]);
    }

    /**
     * Update the specified unit of measure in storage.
     */
    public function update(Request $request, WmUnitofmeasure $uom): RedirectResponse
    {
        $validated = $request->validate([
            'shortname' => 'required|string|max:20|unique:wm_unitofmeasure,shortname,' . $uom->id,
            'longname' => 'required|string|max:50',
            'uomtype' => 'required|string|max:20',
            'isactive' => 'boolean',
        ]);

        $uom->update($validated);

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'update',
            'auditable_type' => WmUnitofmeasure::class,
            'auditable_id' => $uom->id,
            'old_values' => $uom->getOriginal(),
            'new_values' => $uom->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('wms.wm.uom.index')
            ->with('success', 'Unit of Measure updated successfully.');
    }

    /**
     * Remove the specified unit of measure from storage.
     */
   public function destroy($id)
    {
        // Find the unit of measure first
        $uom = WmUnitofmeasure::findOrFail($id);

        // Check if the shortname exists in WmReceiptheader's qtyuom column
        $hasDroptrips = WmReceiptdetail::where('qtyuom', $uom->shortname)->exists();

        if ($hasDroptrips) {
            return response()->json([
                'message' => 'Cannot delete unit of measure. It is used by another record.'
            ], 422);
        }

        // Delete the unit of measure
        $uom->delete();

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'delete',
            'auditable_type' => WmUnitofmeasure::class,
            'auditable_id' => $uom->id,
            'old_values' => $uom->toArray(),
            'new_values' => null,
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('wms.wm.uom.index')
            ->with('success', 'Unit of Measure deleted successfully.');
    }

    /**
     * Get UOMs for dropdown selection.
     */
    public function getUoms(): \Illuminate\Http\JsonResponse
    {
        $uoms = WmUnitofmeasure::where('isactive', 1)
            ->select('id', 'shortname', 'longname')
            ->orderBy('shortname')
            ->get();

        return response()->json($uoms);
    }
}
