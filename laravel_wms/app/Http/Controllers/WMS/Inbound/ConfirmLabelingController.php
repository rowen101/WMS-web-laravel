<?php

namespace App\Http\Controllers\WMS\Inbound;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\Wms\WmMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class ConfirmLabelingController extends Controller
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
                        'pallet_series_code' => $movement->pallet_series_code ?? null,
                        'total_unitweight' => $movement->total_unitweight ?? 0,
                    ];
                });

            return Inertia::render('WMS/inbound/labeling-confirm/index', [
                'data' => $batches,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Internal server error'], 500);
        }
    }

    /**
     * Confirm batch (store procedure call)
     * Equivalent to POST: api/Batch/ConfirmBatch
     */
    public function confirmBatch(Request $request)
    {
        try {

            $batches = $request->input('batches', []);

            if (empty($batches)) {
                return response()->json(['error' => 'No batch data provided'], 400);
            }

            DB::beginTransaction();

            foreach ($batches as $index => $batch) {

                // Convert to array if it's an object
                $batch = (array)$batch;

                // Debug each field
                foreach (['itemcode', 'receiptno', 'movement_id', 'receiptdetail_id'] as $field) {
                    \Log::info("Batch {$index} - {$field}:", [
                        'value' => $batch[$field] ?? 'NOT_SET',
                        'type' => gettype($batch[$field] ?? null),
                        'isset' => isset($batch[$field]),
                        'empty' => empty($batch[$field] ?? null),
                        'trimmed' => isset($batch[$field]) ? trim($batch[$field]) : 'N/A'
                    ]);
                }

                // Validate with strict checks
                if (!isset($batch['itemcode']) || $batch['itemcode'] === null || trim($batch['itemcode']) === '') {
                    throw new \Exception("Batch {$index}: Item code is required. Value: " . json_encode($batch['itemcode'] ?? null));
                }

                if (!isset($batch['receiptno']) || $batch['receiptno'] === null || trim($batch['receiptno']) === '') {
                    throw new \Exception("Batch {$index}: Receipt number is required");
                }

                DB::select('CALL sproc_100_confirm_batch( ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                    $batch['movement_id'] ?? 0,
                    $batch['receiptdetail_id'] ?? 0,
                    $batch['warehouse_id'] ?? 0,
                    $batch['receiptno'] ?? '',
                    $batch['itemcode'] ?? '',
                    $batch['qtyreceived'] ?? 0,
                    $batch['qtyconfirmed'] ?? 0,
                    $batch['qtyuom'] ?? '',
                    $batch['lotnum'] ?? '',
                    !empty($batch['expirydate']) ? date('Y-m-d H:i:s', strtotime($batch['expirydate'])) : null,
                    !empty($batch['manufacturingdate']) ? date('Y-m-d H:i:s', strtotime($batch['manufacturingdate'])) : null,
                    $batch['createdby'] ?? 'System',
                    now(),
                    $batch['loccode'] ?? '',
                    $batch['total_unitweight'] ?? 0,
                ]);
            }

            DB::commit();

            Audit::create([
                'user_type' => get_class($request->user()),
                'user_id' => $request->user()->id ?? null,
                'event' => 'confirm_batch',
                'auditable_type' => null,
                'auditable_id' => null,
                'old_values' => null,
                'new_values' => ['batches_confirmed' => count($batches)],
            ]);


            return response()->json(['message' => 'Batch confirmed successfully']);
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            return response()->json(['error' => 'Failed to confirm batch: ' . $e->getMessage()], 500);
        }
    }
}
