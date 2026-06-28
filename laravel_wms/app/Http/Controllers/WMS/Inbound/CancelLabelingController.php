<?php

namespace App\Http\Controllers\WMS\Inbound;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use App\Models\Wms\WmMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;


class CancelLabelingController extends Controller
{


    public function index(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            return response()->json(['error' => 'warehouse_id is required'], 400);
        }

        try {
            $batches = WmMovement::with([
                'receiptDetail',
                'receiptDetail.receiptHeader',
                'receiptDetail.itemMaster',
                'locationTo'
            ])
                ->where('warehouse_id', $warehouseId)
                ->where(function ($query) {
                    $query->whereNotExists(function ($subQuery) {
                        $subQuery->select(DB::raw(1))
                            ->from('wm_movement as mh')
                            ->whereColumn('mh.id', 'wm_movement.id')
                            ->where('mh.movementcode', 'PA');
                    });
                })
                ->get()
                ->map(function ($movement) {
                    $detail = $movement->receiptDetail;
                    $header = $detail->receiptHeader ?? null;
                    $item = $detail->itemMaster ?? null;
                    $location = $movement->locationTo;

                    return [
                        'warehouse_id' => $movement->warehouse_id,
                        'id' => $movement->id,
                        'rd_id' => $movement->receiptdetail_id,
                        'locationto_id' => $movement->locationto_id,
                        'receiptno' => $header->receiptno ?? null,
                        'itemcode' => $item->itemcode ?? null,
                        'description' => $item->description ?? null,
                        'qtyreceived' => (int) ($detail->qtyreceived ?? 0),
                        'qtyconfirmed' => (int) $movement->moveqty,
                        'moveuom' => $movement->moveuom,
                        'lotnum' => $movement->lotnum,
                        'expirydate' => $movement->expirydate,
                        'manufacturingdate' => $movement->manufacturingdate,
                        'inventorystatus' => $movement->inventorystatus,
                        'createdby' => $movement->createdby,
                        'created_at' => $movement->created_at,
                        'loccode' => $location->loccode ?? null,
                        'locationtype' => $location->locationtype ?? null,
                        'rr_Date' => $header->createdate ?? null,
                        'type' => $header->referenceno ?? null,
                        'supname' => $header->supname ?? null,
                        'pallet_id' => $movement->pallet_id ?? 0,
                        'pallet_series_code' => $movement->pallet_series_code ?? null,
                        'total_unitweight' => $movement->total_unitweight ?? 0,
                    ];
                });

            return Inertia::render('WMS/inbound/cancel-labeling/index', [
                'data' => $batches,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Internal server error'], 500);
        }
    }

     public function destroy(Request $request)
{
    $warehouseId = $request->input('warehouse_id');
    $ids = $request->input('ids');

    if (!$warehouseId || $warehouseId <= 0) {
        return redirect()->back()->with('error', 'Valid warehouse ID is required');
    }

    if (!$ids || !is_array($ids) || empty($ids)) {
        return redirect()->back()->with('error', 'Please provide batch IDs');
    }

    if (collect($ids)->contains(function ($id) {
        return $id <= 0;
    })) {
        return redirect()->back()->with('error', 'All batch IDs must be positive numbers');
    }

    try {
        $deletedCount = WmMovement::where('warehouse_id', $warehouseId)
            ->whereIn('id', $ids)
            ->delete();

        if ($deletedCount > 0) {
            Audit::create([
                'user_type' => get_class(request()->user()),
                'user_id' => Auth::id() ?? null,
                'event' => 'delete',
                'auditable_type' => WmMovement::class,
                'auditable_id' => null,
                'old_values' => null,
                'url' => request()->fullUrl(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'new_values' => ['deleted_count' => $deletedCount],
            ]);

            return redirect()->back()->with('success', "$deletedCount batch(es) deleted successfully");
        } else {
            return redirect()->back()->with('error', 'No matching batches found');
        }
    } catch (\Exception $e) {
        Log::error('Error deleting batches: ' . $e->getMessage());
        return redirect()->back()->with('error', 'Internal server error');
    }
}

}
