<?php

namespace App\Http\Controllers\WMS\wm;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Core\Audit;
use App\Models\Wms\Views\ViewWmLocation;
use App\Models\Wms\WmLocation;
use App\Models\Wms\WmLocationGroup;
use App\Models\Wms\WmTransactionCode;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class LocationController extends Controller
{
    /**
     * Display the location index page.
     */
    public function index(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        $locations = WmLocation::with('warehouse', 'room')
            ->where('warehouse_id', $warehouseId)
            ->orderBy('loccode')
            ->get();

         $locationGroup = WmLocationGroup::where('isactive', 1)
            ->orderBy('sortorder')
            ->get()
            ->map(function ($item) {
                return ['id' => $item->code, 'label' => $item->description];
            });

        $locationTypes = WmTransactionCode::where('transaction_name', 'LOCATION')
            ->where('isactive', 1)
            ->orderBy('identitycode')
            ->get()
            ->map(function ($item) {
                return ['id' => $item->identitycode, 'label' => $item->identitycode];
            });

         $abctype = WmTransactionCode::where('transaction_key', 'ABCCODE')
            ->where('isactive', 1)
            ->orderBy('identitycode')
            ->get()
            ->map(function ($item) {
                return ['id' => $item->identitycode, 'label' => $item->description];
            });

        return Inertia::render('WMS/wm/location-master/Index', [
            'masterlist' => $locations,
            'locationtypes' => $locationTypes,
            'locationgroup' => $locationGroup,
            'abctype' => $abctype
        ]);
    }



    /**
     * Get all locations as JSON (API endpoint).
     */
    public function getAll(): JsonResponse
    {
        $locations = WmLocation::with('warehouse')->get();
        return response()->json($locations);
    }

    /**
     * Display the create location page.
     */
    public function create()
    {
        return redirect()->route('wms.wm.locations.index');
    }

    /**
     * Store a newly created location.
     */
 public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'warehouse_id' => 'required|exists:wm_warehouse,id',
        'room_id' => 'nullable|integer',
        'loccode' => [
            'required',
            'string',
            'max:20',
            Rule::unique('wm_location', 'loccode')->where(fn ($q) => $q->where('warehouse_id', $request->warehouse_id)),
        ],
        'locationgroup' => 'nullable|string|max:20',
        'locationtype' => 'required|string|max:20',
        'abccode' => 'required|string|max:20',
        'description' => 'nullable|string|max:50',
        'batchcapacity' => 'nullable|integer|min:1|max:999999',
        'drivezone' => 'nullable|string|max:20',
        'putawayorder' => 'nullable|integer|min:0',
        'isactive' => 'nullable|integer|in:0,1',
        'islockin' => 'nullable|integer|in:0,1',
        'islockout' => 'nullable|integer|in:0,1',
        'isoverflow' => 'nullable|integer|in:0,1',
        'isvirtual' => 'nullable|integer|in:0,1',
    ]);

    if ($validator->fails()) {
        if ($request->expectsJson()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        return back()->withErrors($validator)->withInput();
    }

    $username = auth()->user()->username ?? auth()->user()->name ?? 'system';

    $location = WmLocation::create([
        'warehouse_id' => $request->warehouse_id,
        'room_id' => $request->room_id ?? 0,
        'loccode' => $request->loccode,
        'locationgroup' => $request->locationgroup ?? '0',
        'locationtype' => $request->locationtype,
        'abccode' => $request->abccode,
        'description' => $request->description,
        'batchcapacity' => $request->batchcapacity ?? 1,
        'drivezone' => $request->drivezone,
        'putawayorder' => $request->putawayorder ?? 0,
        'isactive' => $request->isactive ?? 1,
        'islockin' => $request->islockin ?? 0,
        'islockout' => $request->islockout ?? 0,
        'isoverflow' => $request->isoverflow ?? 0,
        'isvirtual' => $request->isvirtual ?? 0,
        'createdby' => $username,
        'created_at' => now(),
        'updatedby' => $username,
        'updated_at' => now()
    ]);

    // Add AuditLog for location creation
    Audit::create([
        'user_type' => get_class(Auth::user()),
        'user_id' => Auth::id(),
        'event' => 'create',
        'auditable_type' => WmLocation::class,
        'auditable_id' => $location->id,
        'old_values' => null,
        'new_values' => $location->toArray(),
        'url' => request()->fullUrl(),
        'user_agent' => request()->userAgent(),
        'ip_address' => request()->ip(),
    ]);

    if ($request->expectsJson()) {
        return response()->json($location->load('warehouse'), 201);
    }

    return redirect()->route('wms.wm.locations.index')->with('success', 'Location created successfully');
}

    /**
     * Display the specified location.
     */
    public function show($id)
    {
        $location = WmLocation::with('warehouse')->find($id);

        if (!$location) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Location not found'], 404);
            }
            abort(404);
        }

        if (request()->expectsJson()) {
            return response()->json($location);
        }

        return Inertia::render('WMS/system-admin/warehouse-management/location-master/List', [
            'location' => $location
        ]);
    }

    /**
     * Display the edit location page.
     */
    public function edit($id)
    {
        return redirect()->route('wms.wm.locations.index');
    }

    /**
     * Update the specified location.
     */
    public function update(Request $request, $id)
    {
        $location = WmLocation::find($id);

        if (!$location) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Location not found'], 404);
            }
            abort(404);
        }

        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'required|exists:wm_warehouse,id',
            'room_id' => 'nullable|integer|exists:wm_rooms,id',
            'loccode' => [
                'required',
                'string',
                'max:20',
                Rule::unique('wm_location', 'loccode')
                    ->ignore($id)
                    ->where(fn ($q) => $q->where('warehouse_id', $request->warehouse_id)),
            ],
            'locationgroup' => 'required|string|max:20',
            'locationtype' => 'required|string|max:20',
            'abccode' => 'required|string|max:20',
            'description' => 'nullable|string|max:50',
            'batchcapacity' => 'nullable|integer|min:1',
            'drivezone' => 'nullable|string|max:20',
            'putawayorder' => 'nullable|integer|min:0',
            'isactive' => 'nullable|integer|in:0,1',
            'islockin' => 'nullable|integer|in:0,1',
            'islockout' => 'nullable|integer|in:0,1',
            'isoverflow' => 'nullable|integer|in:0,1',
            'isvirtual' => 'nullable|integer|in:0,1',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        $username = auth()->user()->username ?? auth()->user()->name ?? 'system';

        $location->update([
            'warehouse_id' => $request->warehouse_id,
            'room_id' => $request->room_id ?? $location->room_id,
            'loccode' => $request->loccode,
            'locationgroup' => $request->locationgroup,
            'locationtype' => $request->locationtype,
            'abccode' => $request->abccode,
            'description' => $request->description,
            'batchcapacity' => $request->batchcapacity ?? $location->batchcapacity,
            'drivezone' => $request->drivezone,
            'putawayorder' => $request->putawayorder ?? $location->putawayorder,
            'isactive' => $request->isactive ?? $location->isactive,
            'islockin' => $request->islockin ?? $location->islockin,
            'islockout' => $request->islockout ?? $location->islockout,
            'isoverflow' => $request->isoverflow ?? $location->isoverflow,
            'isvirtual' => $request->isvirtual ?? $location->isvirtual,
            'updatedby' => $username,
            'updated_at' => now()
        ]);

        // Log audit
         $oldValues = $location->toArray();
         Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'update',
            'auditable_type' => WmLocation::class,
            'auditable_id' => $location->id,
            'old_values' => $oldValues,
            'new_values' => $location->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);
        if ($request->expectsJson()) {
            return response()->json($location->load('warehouse'));
        }

        return redirect()->route('wms.wm.locations.index')->with('success', 'Location updated successfully');
    }

    /**
     * Remove the specified location.
     */
    public function destroy($id)
    {
        $location = WmLocation::find($id);

        if (!$location) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Location not found'], 404);
            }
            abort(404);
        }

        $location->delete();

        if (request()->expectsJson()) {
            return response()->json(['message' => 'Location deleted successfully']);
        }

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'delete',
            'auditable_type' => WmLocation::class,
            'auditable_id' => $location->id,
            'old_values' => $location->toArray(),
            'new_values' => null,
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('wms.locations.index')->with('success', 'Location deleted successfully');
    }
public function getLocationisActive($warehouseId,$loccode)
{
        $location = ViewWmLocation::where('warehouse_id', $warehouseId)
            ->where('loccode', $loccode)
            ->where('isactive', true)
            ->first();

        if (!$location) {
            return response()->json(['message' => 'Location not found'], 404);
        }

        return response()->json($location);
    }

    public function getLocationTypeisActive($warehouseId,$type)
{
        $location = WmLocation::where('warehouse_id', $warehouseId)
            ->where('locationtype', $type)
            ->where('isactive', true)
            ->first();

        if (!$location) {
            return response()->json(['message' => 'Shipping location not maintained for this warehouse'], 404);
        }

        return response()->json($location);
    }

    /**
     * Get locations by warehouse for dropdown/selection.
     */
    public function getByWarehouse($warehouseId): JsonResponse
    {
        $locations = WmLocation::where('warehouse_id', $warehouseId)
            ->where('isactive', true)
            ->select('id', 'loccode', 'locationtype', 'locationgroup')
            ->orderBy('loccode')
            ->get();

        return response()->json($locations);
    }
}
