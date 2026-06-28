<?php

namespace App\Http\Controllers\WMS\wm;

use App\Http\Controllers\Controller;
use App\Http\Requests\WMS\CustomerStoreRequest;
use App\Http\Requests\WMS\CustomerUpdateRequest;
use App\Models\Core\Audit;
use App\Models\Wms\WmCustomer;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    /**
     * Display a listing of the customers.
     */
    public function index()
    {
        $data = WmCustomer::orderBy('created_at', 'desc')
            ->orderBy('cuscode')
            ->get()
            ->append(['creator']);

        return Inertia::render('WMS/wm/customer/index', [
            'masterlist' => $data,
        ]);
    }

    /**
     * Show the form for creating a new customer.
     */
    public function create(): Response
    {
        $warehouses = WmWarehouse::where('isactive', 1)
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get();

        return Inertia::render('WMS/system-admin/warehouse-management/customer-master/Create', [
            'warehouses' => $warehouses,
        ]);
    }

    /**
     * Store a newly created customer in storage.
     */
    public function store(CustomerStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $validated['createdby'] = auth()->user()->username ?? 'system';
        $validated['created_at'] = now();

        $customer = WmCustomer::create($validated);

        // Log audit
        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'create',
            'auditable_type' => WmCustomer::class,
            'auditable_id' => $customer->id,
            'old_values' => null,
            'new_values' => $customer->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('wms.wm.customers.index')
            ->with('success', 'Customer created successfully.');
    }

    /**
     * Display the specified customer.
     */
    public function show(WmCustomer $customer): Response
    {
        $customer->load('warehouse');

        return Inertia::render('WMS/system-admin/warehouse-management/customer-master/Show', [
            'customer' => $customer,
        ]);
    }

    /**
     * Show the form for editing the specified customer.
     */
    public function edit(WmCustomer $customer): Response
    {
        $warehouses = WmWarehouse::where('isactive', 1)
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get();

        return Inertia::render('WMS/system-admin/warehouse-management/customer-master/Edit', [
            'customer' => $customer,
            'warehouses' => $warehouses,
        ]);
    }

    /**
     * Update the specified customer in storage.
     */
    public function update(CustomerUpdateRequest $request, WmCustomer $customer): RedirectResponse
    {
        $validated = $request->validated();

        $validated['updatedby'] = auth()->user()->username ?? 'system';
        $validated['updated_at'] = now();

        $oldValues = $customer->toArray();
        $customer->update($validated);

        // Log audit
        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'update',
            'auditable_type' => WmCustomer::class,
            'auditable_id' => $customer->id,
            'old_values' => $oldValues,
            'new_values' => $customer->fresh()->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('wms.wm.customers.index')
            ->with('success', 'Customer updated successfully.');
    }

    /**
     * Remove the specified customer from storage.
     */
    public function destroy(WmCustomer $customer): RedirectResponse
    {
        $customer->delete();

        // Log audit
        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'delete',
            'auditable_type' => WmCustomer::class,
            'auditable_id' => $customer->id,
            'old_values' => $customer->toArray(),
            'new_values' => null,
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('wms.wm.customers.index')
            ->with('success', 'Customer deleted successfully.');
    }
}
