<?php

namespace App\Http\Controllers\WMS\wm;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Core\Audit;
use App\Models\Wms\WmItemmaster;
use App\Models\Wms\WmTransactionCode;
use App\Models\Wms\WmUnitofmeasure;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ItemMasterController extends Controller
{
    /**
     * Display the item master index page.
     */
    public function index(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        $items = WmItemmaster::with('warehouse')
        ->where('warehouse_id', $warehouseId)
        ->orderBy('itemcode')->get();
        $unitofmeasures = WmUnitofmeasure::where('isactive', 1)
            ->select('shortname','longname')
            ->orderBy('shortname')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->shortname,
                    'label' => $item->shortname,
                    'longname' => $item->longname,
                ];
            });

         $abctype = WmTransactionCode::where('transaction_key', 'ABCCODE')
            ->where('isactive', 1)
            ->orderBy('identitycode')
            ->get()
            ->map(function ($item) {
                return ['id' => $item->identitycode, 'label' => $item->description];
            });

        return Inertia::render('WMS/wm/item-master/index', [
            'masterlist' => $items,
            'unitofmeasures' => $unitofmeasures,
            'abctype' => $abctype
        ]);
    }

    public function getItemActive(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;


        $items = WmItemmaster::with('warehouse')
        ->where('warehouse_id', $warehouseId)
        ->where('status', 'A')
        ->orderBy('itemcode')->get();

        return response()->json([
            'success' => true,
            'data' => $items
        ]);
    }

    /**
     * Get items by warehouse for dropdown/selection.
     */
    public function getByWarehouse($warehouseId): JsonResponse
    {
        $items = WmItemmaster::where('warehouse_id', $warehouseId)
            ->where('status', 'A')
            ->select('id', 'itemcode', 'description')
            ->orderBy('itemcode')
            ->get();

        return response()->json($items);
    }

    /**
     * Get all items as JSON (API endpoint).
     */
    public function getAll(): JsonResponse
    {
        $items = WmItemmaster::with('warehouse')->orderBy('itemcode')->get();
        return response()->json($items);
    }

    /**
     * Display the create item page.
     */
    public function create()
    {
        return redirect()->route('wms.wm.items.index');
    }

    /**
     * Store a newly created item.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'required|exists:wm_warehouse,id',
            'itemcode' => [
                'required',
                'string',
                'max:20',
                Rule::unique('wm_itemmaster', 'itemcode')->where(fn ($q) => $q->where('warehouse_id', $request->warehouse_id)),
            ],
            'description' => 'required|string|max:255',
            'abccode' => 'nullable|string|max:20',
            'type' => 'nullable|string|max:20',
            'referencecode' => 'nullable|string|max:50',
            'unitcost' => 'nullable|numeric',
            'shelflife' => 'nullable|integer|min:0',
            'shelflifeunit' => 'nullable|string|max:1',
            'salvagedays' => 'nullable|integer|min:0',
            'stockrestriction' => 'nullable|string|max:1',
            'lotformat' => 'nullable|string|max:50',
            'lotformatdate' => 'nullable|string|max:1',
            'batchfindstrategy' => 'nullable|string|max:10',
            'safestocklevel' => 'nullable|numeric|min:0',
            'handlingunit' => 'nullable|string|max:20',
            'eachuom' => 'nullable|string|max:20',
            'unitqtyperbatch' => 'nullable|integer|min:1',
            'eachqtyperhandlingunit' => 'nullable|integer|min:1',
            'unitcontentuom' => 'nullable|string|max:20',
            'unitcontentqty' => 'nullable|integer|min:0',
            'unitvolume' => 'nullable|numeric|min:0',
            'unitweight' => 'nullable|numeric|min:0',
            'handlingunitbarcode' => 'nullable|string|max:50',
            'eachbarcode' => 'nullable|string|max:50',
            'minreplenishmentlvl' => 'nullable|integer|min:0',
            'maxreplenishmentqty' => 'nullable|integer|min:0',
            'caselocation' => 'nullable|string|max:20',
            'eachlocation' => 'nullable|string|max:20',
            'isbatchmanaged' => 'nullable|integer|in:0,1',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        $username = auth()->user()->username ?? auth()->user()->name ?? 'system';

        $item = WmItemmaster::create([
            'warehouse_id' => $request->warehouse_id,
            'itemcode' => $request->itemcode,
            'description' => $request->description,
            'abccode' => $request->abccode,
            'type' => $request->type,
            'referencecode' => $request->referencecode,
            'unitcost' => $request->unitcost ?? 0,
            'shelflife' => $request->shelflife ?? 0,
            'shelflifeunit' => $request->shelflifeunit ?? 'D',
            'salvagedays' => $request->salvagedays ?? 0,
            'stockrestriction' => $request->stockrestriction ?? 'N',
            'lotformat' => $request->lotformat,
            'lotformatdate' => $request->lotformatdate ?? 'M',
            'batchfindstrategy' => $request->batchfindstrategy ?? 'FIFO',
            'safestocklevel' => $request->safestocklevel ?? 0,
            'handlingunit' => $request->handlingunit,
            'eachuom' => $request->eachuom,
            'unitqtyperbatch' => $request->unitqtyperbatch ?? 1,
            'eachqtyperhandlingunit' => $request->eachqtyperhandlingunit ?? 1,
            'unitcontentuom' => $request->unitcontentuom,
            'unitcontentqty' => $request->unitcontentqty ?? 0,
            'unitvolume' => $request->unitvolume ?? 0,
            'unitweight' => $request->unitweight ?? 0,
            'handlingunitbarcode' => $request->handlingunitbarcode,
            'eachbarcode' => $request->eachbarcode,
            'minreplenishmentlvl' => $request->minreplenishmentlvl ?? 0,
            'maxreplenishmentqty' => $request->maxreplenishmentqty ?? 0,
            'caselocation' => $request->caselocation,
            'eachlocation' => $request->eachlocation,
            'isbatchmanaged' => $request->isbatchmanaged ?? 0,
            'status' => ($request->isactive ?? 1) ? 'A' : 'I',
            'createdby' => $username,
            'createdate' => now(),
            'updatedby' => $username,
            'updated_at' => now()
        ]);

        // Log audit
        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'create',
            'auditable_type' => WmItemmaster::class,
            'auditable_id' => $item->id,
            'old_values' => null,
            'new_values' => $item->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        if ($request->expectsJson()) {
            return response()->json($item->load('warehouse'), 201);
        }

        return redirect()->route('wms.wm.items.index')->with('success', 'Item created successfully');
    }

    /**
     * Display the specified item.
     */
    public function show($id)
    {
        $item = WmItemmaster::with('warehouse')->find($id);

        if (!$item) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Item not found'], 404);
            }
            abort(404);
        }

        if (request()->expectsJson()) {
            return response()->json($item);
        }

        return Inertia::render('WMS/wm/item-master/Index', [
            'masterlist' => [$item]
        ]);
    }

    /**
     * Display the edit item page.
     */
    public function edit($id)
    {
        return redirect()->route('wms.wm.items.index');
    }

    /**
     * Update the specified item.
     */
    public function update(Request $request, $id)
    {
        $item = WmItemmaster::find($id);

        if (!$item) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Item not found'], 404);
            }
            abort(404);
        }

        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'required|exists:wm_warehouse,id',
            'itemcode' => [
                'required',
                'string',
                'max:20',
                Rule::unique('wm_itemmaster', 'itemcode')
                    ->ignore($id)
                    ->where(fn ($q) => $q->where('warehouse_id', $request->warehouse_id)),
            ],
            'description' => 'required|string|max:255',
            'abccode' => 'nullable|string|max:20',
            'type' => 'nullable|string|max:20',
            'referencecode' => 'nullable|string|max:50',
            'unitcost' => 'nullable|numeric',
            'shelflife' => 'nullable|integer|min:0',
            'shelflifeunit' => 'nullable|string|max:1',
            'salvagedays' => 'nullable|integer|min:0',
            'stockrestriction' => 'nullable|string|max:1',
            'lotformat' => 'nullable|string|max:50',
            'lotformatdate' => 'nullable|string|max:1',
            'batchfindstrategy' => 'nullable|string|max:10',
            'safestocklevel' => 'nullable|numeric|min:0',
            'handlingunit' => 'nullable|string|max:20',
            'eachuom' => 'nullable|string|max:20',
            'unitqtyperbatch' => 'nullable|integer|min:1',
            'eachqtyperhandlingunit' => 'nullable|integer|min:1',
            'unitcontentuom' => 'nullable|string|max:20',
            'unitcontentqty' => 'nullable|integer|min:0',
            'unitvolume' => 'nullable|numeric|min:0',
            'unitweight' => 'nullable|numeric|min:0',
            'handlingunitbarcode' => 'nullable|string|max:50',
            'eachbarcode' => 'nullable|string|max:50',
            'minreplenishmentlvl' => 'nullable|integer|min:0',
            'maxreplenishmentqty' => 'nullable|integer|min:0',
            'caselocation' => 'nullable|string|max:20',
            'eachlocation' => 'nullable|string|max:20',
            'isbatchmanaged' => 'nullable|integer|in:0,1',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        $username = auth()->user()->username ?? auth()->user()->name ?? 'system';

        $item->update([
            'warehouse_id' => $request->warehouse_id,
            'itemcode' => $request->itemcode,
            'description' => $request->description,
            'abccode' => $request->abccode,
            'type' => $request->type,
            'referencecode' => $request->referencecode,
            'unitcost' => $request->unitcost,
            'shelflife' => $request->shelflife,
            'shelflifeunit' => $request->shelflifeunit,
            'salvagedays' => $request->salvagedays,
            'stockrestriction' => $request->stockrestriction,
            'lotformat' => $request->lotformat,
            'lotformatdate' => $request->lotformatdate,
            'batchfindstrategy' => $request->batchfindstrategy,
            'safestocklevel' => $request->safestocklevel,
            'handlingunit' => $request->handlingunit,
            'eachuom' => $request->eachuom,
            'unitqtyperbatch' => $request->unitqtyperbatch,
            'eachqtyperhandlingunit' => $request->eachqtyperhandlingunit,
            'unitcontentuom' => $request->unitcontentuom,
            'unitcontentqty' => $request->unitcontentqty,
            'unitvolume' => $request->unitvolume,
            'unitweight' => $request->unitweight,
            'handlingunitbarcode' => $request->handlingunitbarcode,
            'eachbarcode' => $request->eachbarcode,
            'minreplenishmentlvl' => $request->minreplenishmentlvl,
            'maxreplenishmentqty' => $request->maxreplenishmentqty,
            'caselocation' => $request->caselocation,
            'eachlocation' => $request->eachlocation,
            'isbatchmanaged' => $request->isbatchmanaged ?? $item->isbatchmanaged,
            'status' => ($request->isactive ?? $item->isactive) ? 'A' : 'I',
            'updatedby' => $username,
            'updated_at' => now()
        ]);

        if ($request->expectsJson()) {
            return response()->json($item->load('warehouse'));
        }
        $oldValues = $item->toArray();
        // Log audit

        Audit::create([
            'user_type' => get_class(Auth::user()),
            'user_id' => Auth::id(),
            'event' => 'update',
            'auditable_type' => WmItemmaster::class,
            'auditable_id' => $item->id,
            'old_values' => $oldValues,
            'new_values' => $item->toArray(),
            'url' => request()->fullUrl(),
            'user_agent' => request()->userAgent(),
            'ip_address' => request()->ip(),
        ]);

        return redirect()->route('wms.wm.items.index')->with('success', 'Item updated successfully');
    }

    /**
     * Remove the specified item.
     */
    public function destroy($id)
    {
        $item = WmItemmaster::find($id);

        if (!$item) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Item not found'], 404);
            }
            abort(404);
        }

        $item->delete();

        if (request()->expectsJson()) {
            return response()->json(['message' => 'Item deleted successfully']);
        }

            // Log audit
            Audit::create([
                'user_type' => get_class(Auth::user()),
                'user_id' => Auth::id(),
                'event' => 'delete',
                'auditable_type' => WmItemmaster::class,
                'auditable_id' => $item->id,
                'old_values' => $item->toArray(),
                'new_values' => null,
                'url' => request()->fullUrl(),
                'user_agent' => request()->userAgent(),
                'ip_address' => request()->ip(),
            ]);

        return redirect()->route('wms.wm.items.index')->with('success', 'Item deleted successfully');
    }

    /**
     * Get items for dropdown/selection.
     */
    public function getItems(): JsonResponse
    {
        $items = WmItemmaster::where('status', 'A')
            ->select('id', 'itemcode', 'description')
            ->orderBy('itemcode')
            ->get();

        return response()->json($items);
    }
}
