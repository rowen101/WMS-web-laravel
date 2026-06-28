<?php

namespace App\Http\Controllers\WMS\outbound;

use App\Http\Controllers\Controller;
use App\Models\ApplicationSetting;
use App\Models\Core\Audit;
use App\Models\Wms\WmDispatchDetail;
use App\Models\Wms\WmDispatchHeader;
use App\Models\Wms\WmDispatchPlan;
use App\Models\Wms\WmIssuanceDetail;
use App\Models\Wms\WmIssuanceHeader;
use App\Models\Wms\WmTrucker;
use App\Models\Wms\WmTrucktype;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class DisptachController extends Controller
{
    /**
     * Display a listing of dispatch plans
     */
    public function index(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }

        if (!$warehouseId) {
            return Inertia::render('WMS/outbound/dispatch-plan/index', [
                'receipts' => [],
                'warehouses' => WmWarehouse::where('isactive', 1)
                    ->select('id', 'code', 'description')
                    ->orderBy('code')
                    ->get(),
                'currentWarehouse' => null,
                'filters' => $request->only(['search', 'warehouse_id', 'status', 'date_from', 'date_to']),
            ]);
        }

        $appSettings = ApplicationSetting::first() ?? new ApplicationSetting([
            'appname' => 'WMS Application',
            'warehouse' => 'Main Warehouse',
            'address' => 'N/A',
            'phone' => 'N/A',
            'website' => 'N/A',
        ]);

        $query = WmDispatchHeader::with([
            'warehouse',
            'dispatchDetails',
            'dispatchPlans' => function ($q) {
                $q->with(['issuanceHeader.issuanceDetails']);
            }
        ])
            ->where('warehouse_id', $warehouseId)
            ->orderBy('id', 'desc');

        $issuances = WmIssuanceHeader::with('customer')
            ->whereIn('status', ['O', 'P'])
            ->when($warehouseId, function ($query) use ($warehouseId) {
                $query->where('warehouse_id', $warehouseId);
            })
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($issuance) {
                return [
                    'id' => $issuance->id,
                    'issuanceno' => $issuance->issuanceno,
                    'cusname' => $issuance->cusname,
                    'customer_name' => $issuance->customer?->name,
                    'transdate' => $issuance->transdate,
                    'total_orderweight' => $issuance->total_orderweight,
                    'status' => $issuance->status,
                    'remarks' => $issuance->remarks,
                ];
            });
        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('dispatchdate', '>=', $request->get('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('dispatchdate', '<=', $request->get('date_to'));
        }

        $dispatches = $query->get()->map(function ($dispatch) {
            return [
                'id' => $dispatch->id,
                'dispatchno' => $dispatch->dispatchno,
                'issuanceid' => DB::table('wm_issuanceheader')
                    ->join('wm_dispatchplan', 'wm_issuanceheader.id', '=', 'wm_dispatchplan.issuanceheader_id')
                    ->where('wm_dispatchplan.dispatchheader_id', $dispatch->id)
                    ->value('wm_issuanceheader.id'),
                'issuanceno' => DB::table('wm_issuanceheader')
                    ->join('wm_dispatchplan', 'wm_issuanceheader.id', '=', 'wm_dispatchplan.issuanceheader_id')
                    ->where('wm_dispatchplan.dispatchheader_id', $dispatch->id)
                    ->value('wm_issuanceheader.issuanceno'),
                'warehouse_id' => $dispatch->warehouse_id,
                'dispatchdate' => $dispatch->dispatchdate,
                'waybillno' => $dispatch->waybillno,
                'waybilldate' => $dispatch->waybilldate,
                'truckercode' => $dispatch->truckercode,
                'trucktype' => $dispatch->trucktype,
                'driver' => $dispatch->driver,
                'plateno' => $dispatch->plateno,
                'shipmode' => $dispatch->shipmode,
                'deliverydate' => $dispatch->deliverydate,
                'departuredate' => $dispatch->departuredate,
                'route' => $dispatch->route,
                'volume' => $dispatch->volume,
                'weight' => $dispatch->weight,
                'documentno' => $dispatch->documentno,
                'amount' => $dispatch->amount,
                'loadingstart' => $dispatch->loadingstart,
                'loadingfinish' => $dispatch->loadingfinish,
                'remarks' => $dispatch->remarks,
                'status' => $dispatch->status,
                'createdby' => $dispatch->created_by,
                'updatedby' => $dispatch->updated_by,
                'created_at' => $dispatch->created_at,
                'updated_at' => $dispatch->updated_at,
                'Details' => count($dispatch->dispatchDetails) > 0
                    ? $dispatch->dispatchDetails->map(function ($detail) {
                        return [
                            'id' => $detail->id,
                            'dispatchheader_id' => $detail->dispatchheader_id,
                            'issuancedetail_id' => $detail->issuancedetail_id,
                            'itemmaster_id' => $detail->itemmaster_id,
                            'labelno' => $detail->labelno,
                            'description' => $detail->description,
                            'qtyserved' => $detail->qtyserved,
                            'qtyuom' => $detail->qtyuom,
                            'lotnum' => $detail->lotnum,
                            'expirydate' => $detail->expirydate,
                            'manufacturedate' => $detail->manufacturedate,
                            'inventorystatus' => $detail->inventorystatus,
                            'unitweight' => $detail->unitweight ?? 0,
                            'created_by' => $detail->created_by,
                            'created_at' => $detail->created_at,
                        ];
                    })->toArray()
                    : $dispatch->dispatchPlans->flatMap(function ($plan) {
                        $issuanceHeader = $plan->issuanceHeader;
                        if (!$issuanceHeader || !$issuanceHeader->issuanceDetails) {
                            return [];
                        }

                        return $issuanceHeader->issuanceDetails->map(function ($detail) use ($plan) {
                            return [
                                'id' => $detail->id,
                                'dispatchheader_id' => $plan->dispatchheader_id,
                                'issuancedetail_id' => $detail->id,
                                'itemmaster_id' => $detail->itemmaster_id,
                                'labelno' => null,
                                'itemcode' => DB::table('wm_itemmaster')->where('id', $detail->itemmaster_id)->value('itemcode'),
                                'description' => $detail->itemMaster ? $detail->itemMaster->description : null,
                                'qtyserved' => $detail->qtyserved ?? $detail->qtyordered ?? 0,
                                'qtyuom' => $detail->qtyuom,
                                'lotnum' => $detail->lotnumrequired,
                                'expirydate' => null,
                                'manufacturedate' => null,
                                'inventorystatus' => null,
                                'unitweight' => $detail->total_unitweight ?? 0,
                                'created_by' => $detail->created_by ?? $plan->createdby,
                                'created_at' => $detail->created_at,
                            ];
                        });
                    })->toArray(),
            ];
        });

        return Inertia::render('WMS/outbound/dispatch-plan/index', [
            'dispatches' => $dispatches,
            'issuances' => $issuances,
            'warehouses' => WmWarehouse::where('isactive', 1)
                ->select('id', 'code', 'description')
                ->orderBy('code')
                ->get(),
            'currentWarehouse' => $warehouseId,
            'filters' => $request->only(['search', 'warehouse_id', 'status', 'date_from', 'date_to']),
            'appSettings' => $appSettings,
        ]);
    }

    /**
     * Store a newly created dispatch plan
     */
 public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'required|integer|exists:wm_warehouse,id',
            'dispatchdate' => 'required|date',
            'waybillno' => 'nullable|string|max:50',
            'waybilldate' => 'nullable|date',
            'truckercode' => 'nullable|string|max:50',
            'trucktype' => 'nullable|string|max:50',
            'driver' => 'nullable|string|max:100',
            'plateno' => 'nullable|string|max:50',
            'shipmode' => 'nullable|string|max:50',
            'deliverydate' => 'nullable|date',
            'departuredate' => 'nullable|date',
            'route' => 'nullable|string|max:100',
            'volume' => 'nullable|numeric|min:0',
            'weight' => 'nullable|numeric|min:0',
            'documentno' => 'nullable|string|max:50',
            'amount' => 'nullable|numeric|min:0',
            'loadingstart' => 'nullable|date_format:Y-m-d\TH:i',
            'loadingfinish' => 'nullable|date_format:Y-m-d\TH:i',
            'remarks' => 'nullable|string',
            'status' => 'required|string|max:20',
            'issuanceheader_id' => 'required|integer|exists:wm_issuanceheader,id', // Changed from issuance_id
            'plannedqty' => 'required|numeric|min:0.01',
            'actualqty' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();

        try {
            // Create dispatch header
            $dispatch = WmDispatchHeader::create([
                'warehouse_id' => $request->warehouse_id,
                'dispatchdate' => $request->dispatchdate,
                'waybillno' => $request->waybillno,
                'waybilldate' => $request->waybilldate,
                'truckercode' => $request->truckercode,
                'trucktype' => $request->trucktype,
                'driver' => $request->driver,
                'plateno' => $request->plateno,
                'shipmode' => $request->shipmode,
                'deliverydate' => $request->deliverydate,
                'departuredate' => $request->departuredate,
                'route' => $request->route,
                'volume' => $request->volume ?? 0,
                'weight' => $request->weight ?? 0,
                'documentno' => $request->documentno,
                'amount' => $request->amount ?? 0,
                'loadingstart' => $request->loadingstart,
                'loadingfinish' => $request->loadingfinish,
                'remarks' => $request->remarks,
                'status' => $request->status,
                'createdby' => Auth::user()->name ?? 'System',
            ]);

            // Refresh to get the auto-generated dispatchno from MySQL trigger
            $dispatch->refresh();

            // Create dispatch plan (linking to issuance header)
            WmDispatchPlan::create([
                'dispatchheader_id' => $dispatch->id,
                'issuanceheader_id' => $request->issuanceheader_id,
                'plannedqty' => $request->plannedqty,
                'actualqty' => $request->actualqty ?? 0,
                'status' => $request->status,
                'remarks' => $request->remarks,
                'createdby' => Auth::user()->name ?? 'System',
            ]);

            // Update issuance status if needed
            $issuance = WmIssuanceHeader::find($request->issuanceheader_id);
            if ($issuance && $issuance->status === 'O') {
                $issuance->update([
                    'status' => 'P', // Change to "Processing" since dispatch is created
                    'remarks' => ($issuance->remarks ? $issuance->remarks . ' | ' : '') . 'Dispatch created: ' . $dispatch->dispatchno
                ]);
            }

            DB::commit();



             // Log audit for dispatch plan
             Audit::create([
                'user_type' => get_class(request()->user()),
                'user_id' => Auth::id(),
                'event' => 'create',
                'auditable_type' => WmDispatchPlan::class,
                'auditable_id' => $dispatchPlan->id, // Could be set to the dispatch plan ID if needed
                'old_values' => null,
                'new_values' => [
                    'dispatchheader_id' => $dispatch->id,
                    'issuanceheader_id' => $request->issuanceheader_id,
                    'plannedqty' => $request->plannedqty,
                    'actualqty' => $request->actualqty ?? 0,
                    'status' => $request->status,
                    'remarks' => $request->remarks,
                    'createdby' => Auth::user()->name ?? 'System',
                ],
                'url' => request()->fullUrl(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

             // Log audit for issuance update if status changed
             if ($issuance && $issuance->wasChanged('status')) {
                 Audit::create([
                     'user_type' => get_class(request()->user()),
                     'user_id' => Auth::id(),
                     'event' => 'update',
                     'auditable_type' => WmIssuanceHeader::class,
                     'auditable_id' => $issuance->id,
                     'old_values' => ['status' => $issuance->getOriginal('status')],
                     'new_values' => ['status' => $issuance->status],
                     'url' => request()->fullUrl(),
                     'ip_address' => request()->ip(),
                     'user_agent' => request()->userAgent(),
                 ]);
             }

            return redirect()
                ->route('wms.outbound.index')
                ->with('success', 'Dispatch plan created successfully for issuance: ' . $issuance->issuanceno);

        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()
                ->back()
                ->with('error', 'Failed to create dispatch plan: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Update the dispatch plan
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'required|integer|exists:wm_warehouse,id',
            'dispatchdate' => 'required|date',
            'waybillno' => 'nullable|string|max:50',
            'waybilldate' => 'nullable|date',
            'truckercode' => 'nullable|string|max:50',
            'trucktype' => 'nullable|string|max:50',
            'driver' => 'nullable|string|max:100',
            'plateno' => 'nullable|string|max:50',
            'shipmode' => 'nullable|string|max:50',
            'deliverydate' => 'nullable|date',
            'departuredate' => 'nullable|date',
            'route' => 'nullable|string|max:100',
            'volume' => 'nullable|numeric|min:0',
            'weight' => 'nullable|numeric|min:0',
            'documentno' => 'nullable|string|max:50',
            'amount' => 'nullable|numeric|min:0',
            'loadingstart' => 'nullable|date_format:Y-m-d\TH:i',
            'loadingfinish' => 'nullable|date_format:Y-m-d\TH:i',
            'remarks' => 'nullable|string',
            'status' => 'required|string|max:20',
            'issuanceheader_id' => 'required|integer|exists:wm_issuanceheader,id',
            'plannedqty' => 'required|numeric|min:0.01',
            'actualqty' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();

        try {
            $dispatch = WmDispatchHeader::find($id);

            if (!$dispatch) {
                throw new \Exception('Dispatch plan not found');
            }

            // Update header
            $dispatch->update([
                'warehouse_id' => $request->warehouse_id,
                'dispatchdate' => $request->dispatchdate,
                'waybillno' => $request->waybillno,
                'waybilldate' => $request->waybilldate,
                'truckercode' => $request->truckercode,
                'trucktype' => $request->trucktype,
                'driver' => $request->driver,
                'plateno' => $request->plateno,
                'shipmode' => $request->shipmode,
                'deliverydate' => $request->deliverydate,
                'departuredate' => $request->departuredate,
                'route' => $request->route,
                'volume' => $request->volume ?? 0,
                'weight' => $request->weight ?? 0,
                'documentno' => $request->documentno,
                'amount' => $request->amount ?? 0,
                'loadingstart' => $request->loadingstart,
                'loadingfinish' => $request->loadingfinish,
                'remarks' => $request->remarks,
                'status' => $request->status,
                'updatedby' => Auth::user()->name ?? 'System',
            ]);

            // Update or create dispatch plan
            WmDispatchPlan::updateOrCreate(
                ['dispatchheader_id' => $dispatch->id],
                [
                    'issuanceheader_id' => $request->issuanceheader_id,
                    'plannedqty' => $request->plannedqty,
                    'actualqty' => $request->actualqty ?? 0,
                    'status' => $request->status,
                    'remarks' => $request->remarks,
                    'updatedby' => Auth::user()->name ?? 'System',
                ]
            );

            DB::commit();

           Audit::create([
                'user_type' => get_class(request()->user()),
                'user_id' => Auth::id(),
                'event' => 'update',
                'auditable_type' => WmDispatchHeader::class,
                'auditable_id' => $dispatch->id,
                'old_values' => $dispatch->getOriginal(),
                'new_values' => $dispatch->getChanges(),
                'url' => request()->fullUrl(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return redirect()
                ->route('wms.outbound.index')
                ->with('success', 'Dispatch plan updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();


            return redirect()
                ->back()
                ->with('error', 'Failed to update dispatch plan: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Delete a dispatch plan
     */
    public function destroy($id)
    {
        DB::beginTransaction();

        try {
            $dispatch = WmDispatchHeader::find($id);

            if (!$dispatch) {
                return redirect()->back()
                    ->with('error', 'Dispatch plan not found');
            }

            // Delete details first
            WmDispatchDetail::where('dispatchheader_id', $id)->delete();

            // Delete header
            $dispatch->delete();

            DB::commit();

                // Log audit for dispatch deletion
                Audit::create([
                    'user_type' => get_class(request()->user()),
                    'user_id' => Auth::id(),
                    'event' => 'delete',
                    'auditable_type' => WmDispatchHeader::class,
                    'auditable_id' => $id,
                    'old_values' => $dispatch->toArray(),
                    'new_values' => null,
                    'url' => request()->fullUrl(),
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]);

            return redirect()->back()
                ->with('success', 'Dispatch plan deleted successfully');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()
                ->with('error', 'Failed to delete dispatch plan: ' . $e->getMessage());
        }
    }

    /**
     * Get issuance details by ID
     */
    public function getIssuanceDetails($id)
    {
        $issuance = WmIssuanceHeader::with(['issuanceDetails' => function($query) {
            $query->with(['itemMaster']);
        }])->find($id);

        if (!$issuance) {
            return response()->json(['data' => [], 'message' => 'Issuance not found'], 404);
        }

        $details = $issuance->issuanceDetails->map(function ($detail) {
            return [
                'id' => $detail->id,
                'issuancedetail_id' => $detail->id,
                'itemmaster_id' => $detail->itemmaster_id,
                'itemcode' => $detail->itemMaster->itemcode ?? $detail->itemcode,
                'description' => $detail->itemMaster->description ?? $detail->description,
                'qtyordered' => $detail->qtyordered,
                'qtyserved' => $detail->qtyserved ?? 0,
                'qtyuom' => $detail->qtyuom,
                'lotnumrequired' => $detail->lotnumrequired,
                'expirydate' => $detail->expirydate,
                'unitweight' => $detail->total_unitweight ?? 0,
                'total_unitweight' => ($detail->total_unitweight ?? 0) * ($detail->total_unitweight ?? 0),
            ];

        });
        return response()->json([
            'data' => $details,
            'issuance' => [
                'issuanceno' => $issuance->issuanceno,
                'cusname' => $issuance->cusname,
                'transdate' => $issuance->transdate,
                'remarks' => $issuance->remarks,
            ]
        ]);
    }

    /**
     * Get available issuances for selection
     */
    public function getAvailableIssuances(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        $issuances = WmIssuanceHeader::with('customer')
            ->whereIn('status', ['O', 'P'])
            ->when($warehouseId, function ($query) use ($warehouseId) {
                $query->where('warehouse_id', $warehouseId);
            })
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($issuance) {
                return [
                    'id' => $issuance->id,
                    'issuanceno' => $issuance->issuanceno,
                    'cusname' => $issuance->cusname,
                    'customer_name' => $issuance->customer?->name,
                    'transdate' => $issuance->transdate,
                    'total_orderweight' => $issuance->total_orderweight,
                    'status' => $issuance->status,
                    'remarks' => $issuance->remarks,
                ];
            });

        return response()->json(['data' => $issuances]);
    }

    public function getDispatchHeaderOpen()
    {
        $dispatches = WmDispatchHeader::where('status', 'O')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($dispatch) {
                return [
                    'id' => $dispatch->id,
                    'dispatchno' => $dispatch->dispatchno,
                    'dispatchdate' => $dispatch->dispatchdate,
                    'driver' => $dispatch->driver,
                    'plateno' => $dispatch->plateno,
                    'truckercode' => $dispatch->truckercode,
                    'waybillno' => $dispatch->waybillno,
                    'weight' => $dispatch->weight,
                    'volume' => $dispatch->volume,
                    'remarks' => $dispatch->remarks,
                    'status' => $dispatch->status,
                ];
            });

        return inertia('WMS/outbound/dispatch-confirm/index', [
            'dispatches' => $dispatches,
        ]);
    }

    /**
     * Confirm dispatch (change status from O to C)
     */
public function confirm(Request $request, $id)
{
    try {
        $dispatch = WmDispatchHeader::findOrFail($id);

        if ($dispatch->status !== 'O') {
            return response()->json(['message' => 'Only open dispatches can be confirmed'], 400);
        }

        $dispatch->update([
            'status' => 'C',
            'updatedby' => Auth::user()->name ?? 'System',
            'updatedat' => now(),
        ]);

        $dispatch->dispatchPlans->each(function ($plan) {
            // Update dispatch plan status to C
            $plan->update([
                'status' => 'C',
                'updatedby' => Auth::user()->name ?? 'System',
                'updatedat' => now(),
            ]);

            // Log audit for dispatch plan status change
            Audit::create([
                'user_type' => get_class(request()->user()),
                'user_id' => Auth::id(),
                'event' => 'update',
                'auditable_type' => get_class($plan),
                'auditable_id' => $plan->id,
                'old_values' => ['status' => $plan->getOriginal('status')],
                'new_values' => ['status' => $plan->status],
                'url' => request()->fullUrl(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            $issuanceHeader = $plan->issuanceHeader;

            if ($issuanceHeader) {
                $issuanceHeader->update([
                    'status' => 'C',
                ]);

                // Log audit for issuance status change
                Audit::create([
                    'user_type' => get_class(request()->user()),
                    'user_id' => Auth::id(),
                    'event' => 'update',
                    'auditable_type' => WmIssuanceHeader::class,
                    'auditable_id' => $issuanceHeader->id,
                    'old_values' => ['status' => $issuanceHeader->getOriginal('status')],
                    'new_values' => ['status' => $issuanceHeader->status],
                    'url' => request()->fullUrl(),
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]);
            }
        });

        Audit::create([
            'user_type' => get_class(request()->user()),
            'user_id' => Auth::id(),
            'event' => 'update',
            'auditable_type' => WmDispatchHeader::class,
            'auditable_id' => $dispatch->id,
            'old_values' => ['status' => 'O'],
            'new_values' => ['status' => 'C'],
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return redirect()
            ->route('wms.outbound.dispatch-header-open')
            ->with('success', 'Dispatch confirmed successfully.');
    } catch (\Exception $e) {
        return response()->json(['message' => 'Failed to confirm dispatch: ' . $e->getMessage()], 500);
    }
}

    /**
     * Get dispatch report data
     */
    public function getReportData(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        $dispatches = WmDispatchHeader::with([
            'warehouse',
            'dispatchDetails',
            'dispatchPlans' => function ($q) {
                $q->with(['issuanceHeader.issuanceDetails']);
            }
        ])
            ->where('status', 'O')
            ->when($warehouseId, function ($query) use ($warehouseId) {
                $query->where('warehouse_id', $warehouseId);
            })
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($dispatch) {
                return [
                    'id' => $dispatch->id,
                    'dispatchno' => $dispatch->dispatchno,
                    'dispatchdate' => $dispatch->dispatchdate,
                    'driver' => $dispatch->driver,
                    'plateno' => $dispatch->plateno,
                    'truckercode' => $dispatch->truckercode,
                    'waybillno' => $dispatch->waybillno,
                    'weight' => $dispatch->weight,
                    'volume' => $dispatch->volume,
                    'remarks' => $dispatch->remarks,
                    'status' => $dispatch->status,
                    'Details' => count($dispatch->dispatchDetails) > 0
                        ? $dispatch->dispatchDetails->map(function ($detail) {
                            return [
                                'id' => $detail->id,
                                'dispatchheader_id' => $detail->dispatchheader_id,
                                'issuancedetail_id' => $detail->issuancedetail_id,
                                'itemmaster_id' => $detail->itemmaster_id,
                                'labelno' => $detail->labelno,
                                'description' => $detail->description,
                                'qtyserved' => $detail->qtyserved,
                                'qtyuom' => $detail->qtyuom,
                                'lotnum' => $detail->lotnum,
                                'expirydate' => $detail->expirydate,
                                'manufacturedate' => $detail->manufacturedate,
                                'inventorystatus' => $detail->inventorystatus,
                                'unitweight' => $detail->unitweight ?? 0,
                                'created_by' => $detail->created_by,
                                'created_at' => $detail->created_at,
                            ];
                        })->toArray()
                        : $dispatch->dispatchPlans->flatMap(function ($plan) {
                            $issuanceHeader = $plan->issuanceHeader;
                            if (!$issuanceHeader || !$issuanceHeader->issuanceDetails) {
                                return [];
                            }

                            return $issuanceHeader->issuanceDetails->map(function ($detail) use ($plan) {
                                return [
                                    'id' => $detail->id,
                                    'dispatchheader_id' => $plan->dispatchheader_id,
                                    'issuancedetail_id' => $detail->id,
                                    'itemmaster_id' => $detail->itemmaster_id,
                                    'labelno' => null,
                                    'itemcode' => DB::table('wm_itemmaster')->where('id', $detail->itemmaster_id)->value('itemcode'),
                                    'description' => $detail->itemMaster ? $detail->itemMaster->description : null,
                                    'qtyserved' => $detail->qtyserved ?? $detail->qtyordered ?? 0,
                                    'qtyuom' => $detail->qtyuom,
                                    'lotnum' => $detail->lotnumrequired,
                                    'expirydate' => null,
                                    'manufacturedate' => null,
                                    'inventorystatus' => null,
                                    'unitweight' => $detail->total_unitweight ?? 0,
                                    'created_by' => $detail->created_by ?? $plan->createdby,
                                    'created_at' => $detail->created_at,
                                ];
                            });
                        })->toArray(),
                ];
            });

        // Fetch application settings
        $appSettings = ApplicationSetting::first() ?? new ApplicationSetting([
            'appname' => 'WMS Application',
            'warehouse' => 'Main Warehouse',
            'address' => 'N/A',
            'phone' => 'N/A',
            'website' => 'N/A',
        ]);

        return inertia('WMS/outbound/dispatch-report/index', [
            'dispatches' => $dispatches,
            'appSettings' => [
                'appname' => $appSettings->appname,
                'warehouse' => $appSettings->warehouse,
                'address' => $appSettings->address,
                'phone' => $appSettings->phone,
                'website' => $appSettings->website,
            ],
        ]);
    }

    /**
     * Get truckers list
     */
    public function getTruckers()
    {
        $truckers = WmTrucker::where('isactive', 1)
            ->select('truckercode', 'truckername')
            ->orderBy('truckername')
            ->get();

        return response()->json(['data' => $truckers]);
    }

    /**
     * Get truck types list
     */
    public function getTruckTypes()
    {
        $truckTypes = WmTrucktype::where('isactive', 1)
            ->select('typecode', 'description', 'handlingweight', 'handlingvolume')
            ->orderBy('sortorder')
            ->get();

        return response()->json(['data' => $truckTypes]);
    }
}
