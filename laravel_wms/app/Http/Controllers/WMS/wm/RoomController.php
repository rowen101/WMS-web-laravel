<?php

namespace App\Http\Controllers\WMS\wm;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Core\Audit;
use App\Models\Wms\WmInventory;
use App\Models\Wms\WmLocation;
use App\Models\Wms\WmMovement;
use App\Models\Wms\WmRoom;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RoomController extends Controller
{
    /**
     * Display the room index page.
     */
    public function index(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        $rooms = WmRoom::with('warehouse')
            ->where('warehouse_id', $warehouseId)
            ->orderBy('code')
            ->get();

        return Inertia::render('WMS/wm/rooms/Index', [
            'masterlist' => $rooms,
        ]);
    }

    /**
     * Get all rooms as JSON (API endpoint).
     */
    public function getAll(): JsonResponse
    {
        $rooms = WmRoom::with('warehouse')->get();
        return response()->json($rooms);
    }

    /**
     * Display the create room page.
     */
    public function create()
    {
        return redirect()->route('wms.rooms.index');
    }

    /**
     * Store a newly created room.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'required|exists:wm_warehouse,id',
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('wm_rooms', 'code')->where(fn ($q) => $q->where('warehouse_id', $request->warehouse_id)),
            ],
            'description' => 'nullable|string|max:50',
            'status' => 'nullable|string|max:1|in:A,I',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        $username = auth()->user()->username ?? auth()->user()->name ?? 'system';

        $room = WmRoom::create([
            'uuid' => Str::uuid(),
            'warehouse_id' => $request->warehouse_id,
            'code' => $request->code,
            'description' => $request->description,
            'status' => $request->status ?? 'A',
            'createdby' => $username,
            'updatedby' => $username,
        ]);

        // Add AuditLog for room creation
        // Log audit
        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'create',
            'auditable_type' => WmRoom::class,
            'auditable_id' => $room->id,
            'old_values' => null,
            'new_values' => $room->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        if ($request->expectsJson()) {
            return response()->json($room->load('warehouse'), 201);
        }

        return redirect()->route('wms.wm.rooms.index')->with('success', 'Room created successfully');
    }

    /**
     * Display the specified room.
     */
    public function show($id)
    {
        $room = WmRoom::with('warehouse')->find($id);

        if (!$room) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Room not found'], 404);
            }
            abort(404);
        }

        if (request()->expectsJson()) {
            return response()->json($room);
        }

        return Inertia::render('WMS/wm/rooms/List', [
            'room' => $room
        ]);
    }

    /**
     * Display the edit room page.
     */
    public function edit($id)
    {
        return redirect()->route('wms.rooms.index');
    }

    /**
     * Update the specified room.
     */
    public function update(Request $request, $id)
    {
        $room = WmRoom::find($id);

        if (!$room) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Room not found'], 404);
            }
            abort(404);
        }

        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'required|exists:wm_warehouse,id',
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('wm_rooms', 'code')
                    ->ignore($id)
                    ->where(fn ($q) => $q->where('warehouse_id', $request->warehouse_id)),
            ],
            'description' => 'nullable|string|max:50',
            'status' => 'nullable|string|max:1|in:A,I',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        $username = auth()->user()->username ?? auth()->user()->name ?? 'system';

        $room->update([
            'warehouse_id' => $request->warehouse_id,
            'code' => $request->code,
            'description' => $request->description,
            'status' => $request->status ?? $room->status,
            'updatedby' => $username,
        ]);

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'update',
            'auditable_type' => WmRoom::class,
            'auditable_id' => $room->id,
            'old_values' => $room->toArray(),
            'new_values' => $room->fresh()->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        if ($request->expectsJson()) {
            return response()->json($room->load('warehouse'));
        }

        return redirect()->route('wms.rooms.index')->with('success', 'Room updated successfully');
    }

    /**
     * Remove the specified room.
     */
    public function destroy($id)
    {
        $room = WmRoom::find($id);

        if (!$room) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Room not found'], 404);
            }
            abort(404);
        }

        $room->delete();

        if (request()->expectsJson()) {
            return response()->json(['message' => 'Room deleted successfully']);
        }

            Audit::create([
                'user_type' => get_class(Auth::user()),
                'user_id' => Auth::id(),
                'event' => 'delete',
                'auditable_type' => WmRoom::class,
                'auditable_id' => $room->id,
                'old_values' => $room->toArray(),
                'new_values' => null,
                'url' => request()->fullUrl(),
                'user_agent' => request()->userAgent(),
                'ip_address' => request()->ip(),
            ]);

        return redirect()->route('wms.rooms.index')->with('success', 'Room deleted successfully');
    }

    /**
     * Get rooms by warehouse for dropdown/selection.
     */
    public function getByWarehouse($warehouseId): JsonResponse
    {
        $rooms = WmRoom::where('warehouse_id', $warehouseId)
            ->where('status', 'A')
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get();

        return response()->json($rooms);
    }

    /**
     * Get all active rooms for dropdown.
     */
    public function getRooms(): JsonResponse
    {
        $warehouseId = auth()->user()->warehouse_id;

        $rooms = WmRoom::where('warehouse_id', $warehouseId)
            ->where('status', 'A')
            ->select('id', 'code', 'description')
            ->orderBy('code')
            ->get()
            ->map(function ($item) {
                return ['id' => $item->id, 'label' => $item->code];
            });

        return response()->json($rooms);
    }

    /**
     * Get locations for a specific room with movement and inventory status.
     */
   public function getLocationsByRoom($roomId)
{
    try {
        // First, get the room to find its warehouse_id
        $room = WmRoom::find($roomId);

        if (!$room) {
            return response()->json(['error' => 'Room not found'], 404);
        }

        // Get locations for the specific room
        $roomLocations = WmLocation::where('room_id', $roomId)
            ->select('id', 'loccode', 'description', 'locationtype')
            ->get();

        // Get locations with no room_id or room_id = 0 in the same warehouse
        $warehouseLocations = WmLocation::where('warehouse_id', $room->warehouse_id)
            ->where(function($query) {
                $query->whereNull('room_id')
                    ->orWhere('room_id', 0);
            })
            ->select('id', 'loccode', 'description', 'locationtype')
            ->get();

        // Merge both collections
        $locations = $roomLocations->merge($warehouseLocations);

        // Remove duplicates (in case a location appears in both)
        $locations = $locations->unique('id');

        // Sort by loccode
        $locations = $locations->sortBy('loccode')->values();

        // Get all relevant IDs for batch queries
        $locationIds = $locations->pluck('id')->toArray();

        // Only proceed with batch queries if there are locations
        if (!empty($locationIds)) {
            // Batch query all movements and inventories
            $inventories = WmInventory::whereIn('location_id', $locationIds)
                ->pluck('location_id')
                ->toArray();

            $issuanceMovements = WmMovement::whereIn('locationto_id', $locationIds)
                ->where('movementcode', 'IS')
                ->pluck('locationto_id')
                ->toArray();

            $receivingMovements = WmMovement::whereIn('locationto_id', $locationIds)
                ->where('movementcode', 'RR')
                ->pluck('locationto_id')
                ->toArray();
        } else {
            $inventories = $issuanceMovements = $receivingMovements = [];
        }

        // Map statuses to locations
        $locationsWithStatus = $locations->map(function ($location) use ($inventories, $issuanceMovements, $receivingMovements) {
            if (in_array($location->id, $inventories)) {
                $status = 'inventory';
            } elseif (in_array($location->id, $issuanceMovements)) {
                $status = 'issuance';
            } elseif (in_array($location->id, $receivingMovements)) {
                $status = 'receiving';
            } else {
                $status = 'unused';
            }

            return [
                'id' => $location->id,
                'loccode' => $location->loccode,
                'locationtype' => $location->locationtype,
                'status' => $status,
            ];
        });

        return response()->json($locationsWithStatus);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
}
}
