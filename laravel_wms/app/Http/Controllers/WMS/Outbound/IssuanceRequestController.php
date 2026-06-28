<?php

namespace App\Http\Controllers\WMS\Outbound;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Models\Wms\WmCustomer;
use App\Models\Wms\WmWarehouse;
use App\Models\Wms\WmItemmaster;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use App\Models\Wms\WmIssuanceDetail;
use App\Models\Wms\WmIssuanceHeader;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class IssuanceRequestController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Get warehouse_id from request (required parameter like API)
        $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }

        if (!$warehouseId) {
            return Inertia::render('WMS/outbound/issuance-request/index', [
                'receipts' => [],
                'warehouses' => WmWarehouse::where('isactive', 1)
                    ->select('id', 'code', 'description')
                    ->orderBy('code')
                    ->get(),
                'customers' => [],
                'currentWarehouse' => null,
                'filters' => $request->only(['search', 'warehouse_id', 'status', 'date_from', 'date_to']),
            ]);
        }

        $query = WmIssuanceHeader::with(['warehouse', 'customer', 'viewIssuanceDetails'])
            ->where('warehouse_id', $warehouseId)
            ->where('issuancetype', 'I01')
            ->orderBy('id', 'desc');

        // Apply filters
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->get('customer_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('transdate', '>=', $request->get('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('transdate', '<=', $request->get('date_to'));
        }

        $issuances = $query->get()->map(function ($issuance) {
            return [
                'id' => $issuance->id,
                'issuanceno' => $issuance->issuanceno,
                'warehouse_id' => $issuance->warehouse_id,
                'customer_id' => $issuance->customer_id,
                'issuancetype' => $issuance->issuancetype,
                'referenceno' => $issuance->referenceno,
                'documentno' => $issuance->documentno,
                'transdate' => $issuance->transdate,
                'duedate' => $issuance->duedate,
                'cusname' => $issuance->cusname,
                'remarks' => $issuance->remarks,
                'status' => $issuance->status,
                'tracecode' => $issuance->tracecode,
                'recordsource' => $issuance->recordsource,
                'createdby' => $issuance->createdby,
                'UpdatedBy' => $issuance->updatedby,
                'createdate' => $issuance->created_at,
                'updated_at' => $issuance->updated_at,
                'Details' => $issuance->viewIssuanceDetails->map(function ($detail) {
                    return [
                        'id' => $detail->id,
                        'issuanceheader_id' => $detail->issuanceheader_id,
                        'linnum' => $detail->linnum,
                        'itemmaster_id' => $detail->itemmaster_id,
                        'itemcode' => $detail->ItemCode ?? '',
                        'description' => $detail->description ?? '',
                        'qtyordered' => $detail->qtyordered,
                        'qtyserved' => $detail->qtyserved,
                        'qtyuom' => $detail->qtyuom,
                        'lotnumrequired' => $detail->lotnumrequired,
                        'qtyallocated' => $detail->qtyallocated,
                        'qtypicked' => $detail->qtypicked,
                        'total_unitweight' => $detail->total_unitweight
                    ];
                })->toArray(),
            ];
        });

        return Inertia::render('WMS/outbound/issuance-request/index', [
            'receipts' => $issuances,
            'warehouses' => WmWarehouse::where('isactive', 1)
                ->select('id', 'code', 'description')
                ->orderBy('code')
                ->get(),
            'customers' => WmCustomer::where('status', 'A')
                ->orderBy('cusname')
                ->get(['id', 'cuscode', 'cusname', 'leadtime']),
            'currentWarehouse' => $warehouseId,
            'filters' => $request->only(['search', 'warehouse_id', 'status', 'date_from', 'date_to']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('WMS/outbound/issuance-request/Manage');
    }

    /**
     * Store a newly created issuance request.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'required|integer|exists:wm_warehouse,id',
            'customer_id' => 'required|integer|exists:wm_customer,id',
            'transdate' => 'required|date',
            'duedate' => 'required|date',
            'referenceno' => 'nullable|string|max:50',
            'documentno' => 'nullable|string|max:50',
            'remarks' => 'nullable|string',
            'status' => 'required|string|max:20',
            'createdby' => 'required|string|max:50',
            'Details' => 'required|array|min:1',
            'Details.*.itemmaster_id' => 'required|integer|min:0',
            'Details.*.qtyordered' => 'required|numeric|min:0',
            'Details.*.qtyuom' => 'required|string|max:20',
            'Details.*.qtyserved' => 'nullable|numeric|min:0',
            'Details.*.description' => 'nullable|string',
            'Details.*.lotnumrequired' => 'nullable|string|max:50',
            'Details.*.total_unitweight' => 'nullable|numeric',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->with('error', 'Validation failed')
                ->withErrors($validator->errors())
                ->withInput();
        }

        DB::beginTransaction();

        try {
            $customer = WmCustomer::find($request->customer_id);

            $issuanceHeader = WmIssuanceHeader::create([
                'warehouse_id' => $request->warehouse_id,
                'customer_id' => $request->customer_id,
                'issuancetype' => $request->issuancetype,
                'referenceno' => $request->referenceno ?? null,
                'documentno' => $request->documentno ?? null,
                'transdate' => $request->transdate,
                'duedate' => $request->duedate,
                'cusname' => $customer->cusname ?? null,
                'remarks' => $request->remarks ?? null,
                'status' => $request->status,
                'tracecode' => null,
                'recordsource' => 'WEB',
                'createdby' => $request->createdby,
                'created_at' => now()
            ]);

            // Create receipt details - directly using $request->Details like ReceiptController
            if (!empty($request->Details)) {
                $lineNumber = 1;

                foreach ($request->Details as $detailData) {
                    WmIssuanceDetail::create([
                        'issuanceheader_id' => $issuanceHeader->id,
                        'linnum' => $lineNumber++,
                        'itemmaster_id' => $detailData['itemmaster_id'],
                        'qtyordered' => $detailData['qtyordered'],
                        'qtyserved' => $detailData['qtyserved'] ?? 0,
                        'qtyuom' => $detailData['qtyuom'],
                        'lotnumrequired' => $detailData['lotnumrequired'] ?? null,
                        'total_unitweight' => $detailData['total_unitweight'] ?? 0,
                    ]);
                }
            }

            DB::commit();

            Audit::create([
                'user_type' => get_class($request->user()),
                'user_id' => $request->user()->id ?? null,
                'event' => 'create',
                'auditable_type' => WmIssuanceHeader::class,
                'auditable_id' => $issuanceHeader->id,
                'old_values' => null,
                'new_values' => $issuanceHeader->toArray(),
                'url' => request()->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

             return redirect()
                 ->route('wms.outbound.issuance-request.index')
                 ->with('success', 'Issuance request created successfully.');

            return redirect()
                ->route('wms.outbound.issuance-request.index')
                ->with('success', 'Issuance request created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()
                ->back()
                ->with('error', 'Failed to create issuance request: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        return response()->json([], 200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id, Request $request)
    {

    }

    /**
     * Update the specified issuance request (header + details).
     */
    public function update(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'required|integer|exists:wm_warehouse,id',
            'customer_id' => 'required|integer|exists:wm_customer,id',
            'transdate' => 'required|date',
            'duedate' => 'required|date',
            'referenceno' => 'nullable|string|max:50',
            'documentno' => 'nullable|string|max:50',
            'remarks' => 'nullable|string',
            'status' => 'required|string|max:20',
            'updatedby' => 'required|string|max:50',
            'Details' => 'array',
            'Details.*.itemmaster_id' => 'required|integer|min:0',
            'Details.*.qtyordered' => 'required|numeric|min:0',
            'Details.*.qtyuom' => 'required|string|max:20',
            'Details.*.qtyserved' => 'nullable|numeric|min:0',
            'Details.*.description' => 'nullable|string',
            'Details.*.lotnumrequired' => 'nullable|string|max:50',
            'Details.*.total_unitweight' => 'nullable|numeric',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();

        try {
            $issuanceHeader = WmIssuanceHeader::find($id);

            if (!$issuanceHeader) {
                return redirect()->back()
                    ->with('error', 'Issuance request not found')
                    ->withInput();
            }

            $customer = WmCustomer::find($request->customer_id);

            // Update header
            $issuanceHeader->update([
                'warehouse_id' => $request->warehouse_id,
                'customer_id' => $request->customer_id,
                'issuancetype' => $issuanceHeader->issuancetype ?? 'STD',
                'referenceno' => $request->referenceno,
                'documentno' => $request->documentno,
                'transdate' => $request->transdate,
                'duedate' => $request->duedate,
                'cusname' => $customer->cusname ?? '',
                'remarks' => $request->remarks,
                'status' => $request->status,
                'recordsource' => $issuanceHeader->recordsource ?? 'WEB',
                'updatedby' => $request->updatedby,
                'updated_at' => now(),
            ]);

            // Delete existing details
            WmIssuanceDetail::where('issuanceheader_id', $id)->delete();

            // Create new details - directly using $request->Details
            if (!empty($request->Details)) {
                $lineNumber = 1;

                foreach ($request->Details as $detailData) {
                    WmIssuanceDetail::create([
                        'issuanceheader_id' => $issuanceHeader->id,
                        'linnum' => $lineNumber++,
                        'itemmaster_id' => $detailData['itemmaster_id'],
                        'qtyordered' => $detailData['qtyordered'],
                        'qtyserved' => $detailData['qtyserved'] ?? 0,
                        'qtyuom' => $detailData['qtyuom'],
                        'lotnumrequired' => $detailData['lotnumrequired'] ?? null,
                        'total_unitweight' => $detailData['total_unitweight'] ?? 0,
                    ]);
                }
            }

            DB::commit();

            Audit::create([
                'user_type' => get_class(request()->user()),
                'user_id' => Auth::id(),
                'event' => 'update',
                'auditable_type' => WmIssuanceHeader::class,
                'auditable_id' => $issuanceHeader->id,
                'old_values' => $issuanceHeader->getOriginal(),
                'new_values' => $issuanceHeader->getChanges(),
                'url' => request()->fullUrl(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return redirect()
                ->route('wms.outbound.issuance-request.index')
                ->with('success', 'Issuance request updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()
                ->back()
                ->with('error', 'Failed to update issuance request: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        DB::beginTransaction();

        try {
            $issuanceHeader = WmIssuanceHeader::find($id);

            if (!$issuanceHeader) {
                return redirect()->back()
                    ->with('error', 'Issuance request not found')
                    ->withInput();
            }

            // Delete details first
            WmIssuanceDetail::where('issuanceheader_id', $id)->delete();

            // Delete header
            $issuanceHeader->delete();

            DB::commit();

            Audit::create([
                'user_type' => get_class(request()->user()),
                'user_id' => Auth::id(),
                'event' => 'delete',
                'auditable_type' => WmIssuanceHeader::class,
                'auditable_id' => $issuanceHeader->id,
                'old_values' => $issuanceHeader->toArray(),
                'new_values' => null,
                'url' => request()->fullUrl(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return redirect()->back()
                ->with('success', 'Issuance request deleted successfully');

        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()
                ->with('error', 'Failed to delete issuance request: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Get bulk items by item codes and warehouse
     */
    public function getBulkItems(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'warehouse_id' => 'required|integer|exists:wm_warehouse,id',
            'itemCodes' => 'required|array',
            'itemCodes.*' => 'string'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->with('error', 'Validation failed.')
                ->withErrors($validator->errors());
        }

        try {
            $itemCodes = $request->itemCodes;
            $warehouseId = $request->warehouse_id;

            $items = WmItemmaster::whereIn('itemcode', $itemCodes)
                ->where('warehouse_id', $warehouseId)
                ->get();

            $foundCodes = $items->pluck('itemcode')->toArray();
            $notFoundCodes = array_diff($itemCodes, $foundCodes);

            $formattedItems = $items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'itemcode' => $item->itemcode,
                    'description' => $item->description,
                    'eachuom' => $item->eachuom ?? '',
                    'warehouse_id' => $item->warehouse_id,
                    'unitweight' => $item->unitweiht
                ];
            });

            return redirect()->back()
                ->with('success', 'Items retrieved successfully.')
                ->with('data', [
                    'items' => $formattedItems,
                    'notFoundCodes' => array_values($notFoundCodes)
                ]);

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }
}
