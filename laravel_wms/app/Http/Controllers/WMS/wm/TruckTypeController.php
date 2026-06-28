<?php

namespace App\Http\Controllers\WMS\wm;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use App\Models\Wms\WmTrucktype;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class TruckTypeController extends Controller
{
    /**
     * Display a listing of the truck types.
     */
    public function index(): Response
    {
        $data = WmTrucktype::orderBy('typecode')->get();

        return Inertia::render('WMS/wm/trucktype/index', [
            'data' => $data
        ]);
    }

    /**
     * Show the form for creating a new truck type.
     */
    public function create(): Response
    {
        return Inertia::render('WMS/wm/trucktype/index');
    }

    /**
     * Store a newly created truck type in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'typecode' => 'required|string|max:20|unique:wm_trucktype,typecode',
            'description' => 'required|string|max:50',
            'handlingweight' => 'nullable|numeric',
            'handlingvolume' => 'nullable|numeric',
            'sortorder' => 'nullable|integer',
            'isactive' => 'boolean'
        ]);

        $truckType =WmTrucktype::create($validated);

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'create',
            'auditable_type' => WmTrucktype::class,
            'auditable_id' => $truckType->id,
            'old_values' => null,
            'new_values' => $truckType->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()
            ->route('wms.wm.truck-types.index')
            ->with('success', 'Truck type created successfully.');
    }

    /**
     * Display the specified truck type.
     */
    public function show(WmTrucktype $truck_type): Response
    {
        return Inertia::render('WMS/wm/trucktype/index', [
            'truck_type' => $truck_type,
        ]);
    }

    /**
     * Show the form for editing the specified truck type.
     */
    public function edit(WmTrucktype $truck_type): Response
    {
        return Inertia::render('WMS/wm/trucktype/index', [
            'truck_type' => $truck_type,
        ]);
    }

    /**
     * Update the specified truck type in storage.
     */
    public function update(Request $request, $id): RedirectResponse
    {
        $request->validate([
            'typecode' => 'required|string|max:20|unique:wm_trucktype,typecode,' . $id,
            'description' => 'required|string|max:50',
            'handlingweight' => 'nullable|numeric',
            'handlingvolume' => 'nullable|numeric',
            'sortorder' => 'nullable|integer',
            'isactive' => 'boolean'
        ]);

        $truckType = WmTrucktype::findOrFail($id);
        $truckType->update($request->all());

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'update',
            'auditable_type' => WmTrucktype::class,
            'auditable_id' => $truckType->id,
            'old_values' => $truckType->getOriginal(),
            'new_values' => $truckType->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('wms.wm.truck-types.index')
            ->with('success', 'Truck type updated successfully.');
    }

    /**
     * Remove the specified truck type from storage.
     */
    public function destroy($id): RedirectResponse
    {
        $truckType = WmTrucktype::findOrFail($id);
        $truckType->delete();

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'delete',
            'auditable_type' => WmTrucktype::class,
            'auditable_id' => $truckType->id,
            'old_values' => $truckType->toArray(),
            'new_values' => null,
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('wms.wm.truck-types.index')
            ->with('success', 'Truck type deleted successfully.');
    }
}

