<?php

namespace App\Http\Controllers\WMS\wm;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use App\Models\Wms\WmLocation;
use App\Models\Wms\WmLocationGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class LocationGroupController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {

        $locationGroups = WmLocationGroup::orderBy('code')->get();
        return Inertia::render('WMS/wm/location-group/index', [
            'masterlist' => $locationGroups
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
    public function store(Request $request): RedirectResponse
    {
         $validated = $request->validate([
            'code' => 'required|string|max:50|unique:wm_locationgroup,code',
            'description' => 'required|string|max:100',
            'sortorder' => 'required|integer',
            'isactive' => 'boolean'
        ]);

         $WmLocationGroup = WmLocationGroup::create($validated);

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'create',
            'auditable_type' => WmLocationGroup::class,
            'auditable_id' => $WmLocationGroup->id,
            'old_values' => null,
            'new_values' => $WmLocationGroup->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()
            ->route('wms.wm.location-groups.index')
            ->with('success', 'Location Group created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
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
     public function update(Request $request, $id)
    {
         $request->validate([
            'code' => 'required|string|max:50|unique:wm_locationgroup,code,' . $id,
            'description' => 'required|string|max:100',
            'sortorder' => 'required|integer',
            'isactive' => 'boolean'
        ]);

        $locationGroup = WmLocationGroup::findOrFail($id);
        $locationGroup->update($request->all());

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'update',
            'auditable_type' => WmLocationGroup::class,
            'auditable_id' => $locationGroup->id,
            'old_values' => $locationGroup->toArray(),
            'new_values' => $locationGroup->fresh()->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('wms.wm.location-groups.index')
            ->with('success', 'Location Group updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {

        $locationGroup = WmLocationGroup::findOrFail($id);

        $hasDroptrips = WmLocation::where('locationgroupcode', $locationGroup->locationgroup)->exists();

        if ($hasDroptrips) {
            return response()->json([
                'message' => 'Cannot delete location group. It is used by another record.'
            ], 422);
        }

        // Delete the location group
        $locationGroup->delete();

            Audit::create([
                'user_type' => get_class(Auth::user()),
                'user_id' => Auth::id(),
                'event' => 'delete',
                'auditable_type' => WmLocationGroup::class,
                'auditable_id' => $locationGroup->id,
                'old_values' => $locationGroup->toArray(),
                'new_values' => null,
                'url' => request()->fullUrl(),
                'user_agent' => request()->userAgent(),
                'ip_address' => request()->ip(),
            ]);

        return redirect()->route('wms.wm.location-groups.index')
            ->with('success', 'Location Group deleted successfully.');
    }
}
