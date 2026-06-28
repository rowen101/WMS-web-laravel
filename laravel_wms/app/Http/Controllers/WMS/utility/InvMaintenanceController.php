<?php

namespace App\Http\Controllers\WMS\utility;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Models\Wms\WmInventory;
use App\Models\Wms\WmLabel;
use App\Models\Wms\WmItemmaster;
use App\Models\Wms\WmLocation;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Wms\WmIssuanceHeader;
use App\Models\Wms\WmPoheader;
use App\Models\Wms\WmReceiptheader;

class InvMaintenanceController extends Controller
{
    public function batchlock(Request $request)
    {
        $warehouse_id = $request->user()->warehouse_id;

        $batchlist = WmInventory::where('wm_inventory.warehouse_id', $warehouse_id)
            ->join('wm_label', 'wm_inventory.label_id', '=', 'wm_label.id')
            ->join('wm_itemmaster', 'wm_inventory.itemmaster_id', '=', 'wm_itemmaster.id')
            ->join('wm_location', 'wm_inventory.location_id', '=', 'wm_location.id')
            ->select([
                'wm_label.id',
                'wm_label.islock',
                'wm_label.labelno',
                'wm_label.labeltype',
                'wm_label.isvirtual',
                'wm_label.printcount',
                'wm_label.createdby',
                'wm_label.updatedby',
                'wm_label.created_at',
                'wm_label.updated_at',
                'wm_itemmaster.itemcode',
                'wm_itemmaster.description',
                'wm_inventory.quantityuom',
                'wm_inventory.quantity',
                'wm_inventory.lotnum',
                'wm_location.loccode'
            ])
            ->get();

        return Inertia::render('WMS/utility/batchlock/index', [
            'batchlist' => $batchlist
        ]);
    }

    public function toggleBatchLock($id)
    {
        $label = WmLabel::find($id);
        if ($label) {
            $label->islock = !$label->islock;
            $label->save();
        }
        return redirect()->back();
    }

    public function batchlotupdate(Request $request)
    {
        $warehouse_id = $request->user()->warehouse_id;

        $batchlotupdates = WmInventory::where('wm_inventory.warehouse_id', $warehouse_id)
            ->join('wm_receiptdetail', 'wm_inventory.receiptdetail_id', '=', 'wm_receiptdetail.id')
            ->join('wm_receiptheader', 'wm_receiptdetail.receiptheader_id', '=', 'wm_receiptheader.id')
            ->join('wm_label', 'wm_inventory.label_id', '=', 'wm_label.id')
            ->join('wm_itemmaster', 'wm_inventory.itemmaster_id', '=', 'wm_itemmaster.id')
            ->join('wm_location', 'wm_inventory.location_id', '=', 'wm_location.id')
            ->select([
                'wm_inventory.id',
                'wm_receiptheader.receiptno',
                'wm_label.labelno',
                'wm_itemmaster.lotformat',
                'wm_location.loccode',
                'wm_inventory.expirydate',
                'wm_itemmaster.itemcode',
                'wm_itemmaster.description',
                'wm_inventory.quantity',
                'wm_inventory.quantityuom',
                'wm_inventory.updatedby',
                'wm_inventory.updated_at'
            ])
            ->get();

        return Inertia::render('WMS/utility/batchlotupdate/index', [
            'batchlist' => $batchlotupdates
        ]);
    }

    public function updateBatches(Request $request)
    {
        $warehouse_id = $request->user()->warehouse_id;
        $items = $request->input('items');

        if (!$items || !is_array($items) || count($items) === 0) {
            return redirect()->back()->withErrors(['message' => 'Please provide items to update.']);
        }

        try {
            DB::beginTransaction();
            foreach ($items as $item) {
                if (isset($item['id'])) {
                    $updateData = [
                        'updatedby' => $request->user()->id,
                        'updated_at' => now(),
                    ];

                    if (isset($item['lotnum']) && !empty($item['lotnum'])) {
                        $updateData['lotnum'] = $item['lotnum'];
                    }
                    if (isset($item['expirydate']) && !empty($item['expirydate'])) {
                        $updateData['expirydate'] = $item['expirydate'];
                    }
                    // Add manufacturingdate if needed, but for now user focused on lot/expiry

                    WmInventory::where('id', $item['id'])
                        ->where('warehouse_id', $warehouse_id)
                        ->update($updateData);
                }
            }
            DB::commit();

            return redirect()->back()->with('success', 'Batches updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Batch update error: ' . $e->getMessage());
            return redirect()->back()->withErrors(['message' => 'An error occurred while updating batches: ' . $e->getMessage()]);
        }
    }
///Purchase Order
    public function closepo(Request $request)
    {
        $data = WmPoheader::where('warehouse_id', $request->user()->warehouse_id)
            ->where('status', 'O')
            ->get();
        return Inertia::render('WMS/utility/close-po/index', [
            'poList' => $data
        ]);
    }

    public function storepo(Request $request)
    {
        $poheader_id = $request->input('id');
        $poheader = WmPoheader::find($poheader_id);
        if (!$poheader) {
            return redirect()->back()->withErrors(['message' => 'PO Header not found.']);
        }
        $poheader->status = 'C';
        $poheader->save();
        return redirect()->back()->with('success', 'PO closed successfully.');
    }
    public function cancelpo(Request $request)
    {
         $data = WmPoheader::where('warehouse_id', $request->user()->warehouse_id)
            ->where('status', 'O')
            ->get();
        return Inertia::render('WMS/utility/cancel-po/index', [
            'poList' => $data
        ]);
    }

    public function storepocancel(Request $request)
    {
        $poheader_id = $request->input('id');
        $poheader = WmPoheader::find($poheader_id);
        if (!$poheader) {
            return redirect()->back()->withErrors(['message' => 'PO Header not found.']);
        }
        $poheader->status = 'X';
        $poheader->save();
        return redirect()->back()->with('success', 'PO cancelled successfully.');
    }
    ///Receipt
    public function cancelreceipt(Request $request)
    {
          $data = WmReceiptheader::where('warehouse_id', $request->user()->warehouse_id)
        ->where('status', 'O')
        ->whereDoesntHave('receiptDetails.movements', function ($query) {
            $query->where('movementcode', 'RR');
        })
        ->get();
        return Inertia::render('WMS/utility/cancel-receipt/index', [
            'receiptList' => $data
        ]);
    }
    public function closereceipt(Request $request)
{
    $data = WmReceiptheader::where('warehouse_id', $request->user()->warehouse_id)
        ->where('status', 'O')
        ->whereHas('receiptDetails.movements', function ($query) {
            $query->where('movementcode', 'RR');
        })
        ->get();

    return Inertia::render('WMS/utility/close-receipt/index', [
        'receiptList' => $data
    ]);
}
    public function storereceipt(Request $request)
    {
        $receiptheader_id = $request->input('id');
        $receiptheader = WmReceiptheader::find($receiptheader_id);
        if (!$receiptheader) {
            return redirect()->back()->withErrors(['message' => 'Receipt Header not found.']);
        }
        $receiptheader->status = 'C';
        $receiptheader->save();
        return redirect()->back()->with('success', 'Receipt closed successfully.');
    }

    public function storecancelreceipt(Request $request)
    {
        $receiptheader_id = $request->input('id');
        $receiptheader = WmReceiptheader::find($receiptheader_id);
        if (!$receiptheader) {
            return redirect()->back()->withErrors(['message' => 'Receipt Header not found.']);
        }
        $receiptheader->status = 'X';
        $receiptheader->save();
        return redirect()->back()->with('success', 'Receipt cancelled successfully.');
    }
    ///Issuance
    public function closeorder(Request $request)
    {
        $data = WmIssuanceHeader::where('warehouse_id', $request->user()->warehouse_id)
            ->where('status', 'P')
            ->get();
        return Inertia::render('WMS/utility/close-order/index', [
            'orderList' => $data
        ]);
    }

    public function cancelorder(Request $request)
    {
        $data = WmIssuanceHeader::where('warehouse_id', $request->user()->warehouse_id)
            ->where('status', 'O')
            ->get();
        return Inertia::render('WMS/utility/cancel-order/index', [
            'orderList' => $data
        ]);
    }
    public function storecancelorder(Request $request)
    {
        $orderheader_id = $request->input('id');
        $orderheader = WmIssuanceHeader::find($orderheader_id);
        if (!$orderheader) {
            return redirect()->back()->withErrors(['message' => 'Issuance Header not found.']);
        }
        $orderheader->status = 'X';
        $orderheader->save();
        return redirect()->back()->with('success', 'Issuance cancelled successfully.');
    }
    public function storeorder(Request $request)
    {
        $orderheader_id = $request->input('id');
        $orderheader = WmIssuanceHeader::find($orderheader_id);
        if (!$orderheader) {
            return redirect()->back()->withErrors(['message' => 'Issuance Header not found.']);
        }
        $orderheader->status = 'C';
        $orderheader->save();
        return redirect()->back()->with('success', 'Issuance closed successfully.');
    }
}
