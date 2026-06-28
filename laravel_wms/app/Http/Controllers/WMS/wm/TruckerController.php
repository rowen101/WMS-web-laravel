<?php

namespace App\Http\Controllers\WMS\wm;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use App\Models\Wms\WmTrucker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class TruckerController extends Controller
{
    /**
     * Display a listing of the truckers.
     */
    public function index(): Response
    {
        $data = WmTrucker::orderBy('truckercode')->get();

        return Inertia::render('WMS/wm/trucker/index', [
            'data' => $data
        ]);
    }

    /**
     * Show the form for creating a new trucker.
     */
    public function create(): Response
    {
        return Inertia::render('WMS/wm/trucker/index');
    }

    /**
     * Store a newly created trucker in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'truckercode' => 'required|string|max:20|unique:wm_trucker,truckercode',
            'truckername' => 'required|string|max:100',
            'isactive' => 'boolean'
        ]);

        WmTrucker::create($validated);

        $trucker = WmTrucker::create($validated);

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'create',
            'auditable_type' => WmTrucker::class,
            'auditable_id' => $trucker->id,
            'old_values' => null,
            'new_values' => $trucker->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()
            ->route('wms.wm.truckers.index')
            ->with('success', 'Trucker created successfully.');
    }

    /**
     * Display the specified trucker.
     */
    public function show(WmTrucker $trucker): Response
    {
        return Inertia::render('WMS/wm/trucker/index', [
            'trucker' => $trucker,
        ]);
    }

    /**
     * Show the form for editing the specified trucker.
     */
    public function edit(WmTrucker $trucker): Response
    {
        return Inertia::render('WMS/wm/trucker/index', [
            'trucker' => $trucker,
        ]);
    }

    /**
     * Update the specified trucker in storage.
     */
    public function update(Request $request, $id): RedirectResponse
    {
        $request->validate([
            'truckercode' => 'required|string|max:20|unique:wm_trucker,truckercode,' . $id,
            'truckername' => 'required|string|max:100',
            'isactive' => 'boolean'
        ]);

        $trucker = WmTrucker::findOrFail($id);
        $trucker->update($request->all());

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'update',
            'auditable_type' => WmTrucker::class,
            'auditable_id' => $trucker->id,
            'old_values' => $trucker->getOriginal(),
            'new_values' => $trucker->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('wms.wm.truckers.index')
            ->with('success', 'Trucker updated successfully.');
    }

    /**
     * Remove the specified trucker from storage.
     */
    public function destroy($id): RedirectResponse
    {
        $trucker = WmTrucker::findOrFail($id);
        $trucker->delete();

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'delete',
            'auditable_type' => WmTrucker::class,
            'auditable_id' => $trucker->id,
            'old_values' => $trucker->toArray(),
            'new_values' => null,
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('wms.wm.truckers.index')
            ->with('success', 'Trucker deleted successfully.');
    }
}

