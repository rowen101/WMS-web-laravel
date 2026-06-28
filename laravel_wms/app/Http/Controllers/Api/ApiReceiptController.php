<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Wms\WmReceiptheader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ApiReceiptController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $warehouseId = $request->query('warehouseId');
        $search = $request->query('search');

        if (!$warehouseId) {
            return response()->json(['message' => 'Warehouse ID is required'], 400);
        }

        $query = WmReceiptheader::where('warehouse_id', $warehouseId)
            ->whereIn('status', ['O', 'P']);

        if ($search) {
            $query->where('receiptno', 'like', '%' . $search . '%');
        }

        $receipts = $query->orderBy('created_at', 'desc')->get();

        // Transform data to match Flutter model
        $data = $receipts->map(function ($receipt) {
            return [
                'id' => $receipt->id,
                'receiptno' => $receipt->receiptno,
                'warehouse_id' => $receipt->warehouse_id,
                'poheader_id' => $receipt->poheader_id,
                'receiptdate' => $receipt->receiptdate ? $receipt->receiptdate->toIso8601String() : null,
                'receipttype' => $receipt->receipttype,
                'referenceno' => $receipt->referenceno,
                'documentno' => $receipt->documentno,
                'documentdate' => $receipt->documentdate ? $receipt->documentdate->toIso8601String() : null,
                'supplier_id' => $receipt->supplier_id,
                'supname' => $receipt->supname,
                'deliveryno' => $receipt->deliveryno,
                'trucker' => $receipt->trucker,
                'plateno' => $receipt->plateno,
                'cvno' => $receipt->cvno,
                'driver' => $receipt->driver,
                'arrivaldate' => $receipt->arrivaldate ? $receipt->arrivaldate->toIso8601String() : null,
                'unloadingstart' => $receipt->unloadingstart ? $receipt->unloadingstart->toIso8601String() : null,
                'unloadingfinish' => $receipt->unloadingfinish ? $receipt->unloadingfinish->toIso8601String() : null,
                'remarks' => $receipt->remarks,
                'recordsource' => $receipt->recordsource,
                'status' => $receipt->status,
                'createdby' => $receipt->createdby,
                'updatedby' => $receipt->updatedby,
                'created_at' => $receipt->created_at ? $receipt->created_at->toIso8601String() : null,
                'updated_at' => $receipt->updated_at ? $receipt->updated_at->toIso8601String() : null,
            ];
        });

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $warehouseId = $request->query('warehouseId');

        if (!$warehouseId) {
             $warehouseId = $request->input('warehouse_id');
        }

        if (!$warehouseId) {
            return response()->json(['message' => 'Warehouse ID is required'], 400);
        }

        $validator = Validator::make($request->all(), [
            'receiptdate' => 'required|date',
            'supplier_id' => 'required|integer',
            'receiptno' => 'nullable|string|max:20',
            'poheader_id' => 'nullable|integer',
            'receipttype' => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->all();
        $data['warehouse_id'] = $warehouseId;
        $data['createdby'] = $request->user()->name ?? 'API';
        $data['recordsource'] = 'MOBILE'; // Default for mobile app
        // Default status to Open when not provided
        if (empty($data['status'])) {
            $data['status'] = 'O';
        }
        // Ensure receipttype defaults to STD when not provided
        if (empty($data['receipttype'])) {
            $data['receipttype'] = 'STD';
        }
        // If PO is empty, force poheader_id = 0 to satisfy NOT NULL/FK constraints
        if (!array_key_exists('poheader_id', $data) || $data['poheader_id'] === null || $data['poheader_id'] === '' ) {
            $data['poheader_id'] = 0;
        }


        $receipt = WmReceiptheader::create($data);

        // Return the created object in the format Flutter expects
        return response()->json([
            'id' => $receipt->id,
            'receiptno' => $receipt->receiptno,
            'warehouse_id' => $receipt->warehouse_id,
            'poheader_id' => $receipt->poheader_id ? $receipt->poheader_id : 0,
            'receiptdate' => $receipt->receiptdate ? $receipt->receiptdate->toIso8601String() : null,
            'receipttype' => $receipt->receipttype,
            'referenceno' => $receipt->referenceno,
            'documentno' => $receipt->documentno,
            'documentdate' => $receipt->documentdate ? $receipt->documentdate->toIso8601String() : null,
            'supplier_id' => $receipt->supplier_id,
            'supname' => $receipt->supname,
            'deliveryno' => $receipt->deliveryno,
            'trucker' => $receipt->trucker,
            'plateno' => $receipt->plateno,
            'cvno' => $receipt->cvno,
            'driver' => $receipt->driver,
            'arrivaldate' => $receipt->arrivaldate ? $receipt->arrivaldate->toIso8601String() : null,
            'unloadingstart' => $receipt->unloadingstart ? $receipt->unloadingstart->toIso8601String() : null,
            'unloadingfinish' => $receipt->unloadingfinish ? $receipt->unloadingfinish->toIso8601String() : null,
            'remarks' => $receipt->remarks,
            'recordsource' => $receipt->recordsource,
            'status' => $receipt->status,
            'createdby' => $receipt->createdby,
            'updatedby' => $receipt->updatedby,
            'createdate' => $receipt->created_at ? $receipt->created_at->toIso8601String() : null,
            'updatedate' => $receipt->updated_at ? $receipt->updated_at->toIso8601String() : null,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $receipt = WmReceiptheader::find($id);

        if (!$receipt) {
            return response()->json(['message' => 'Receipt not found'], 404);
        }

        return response()->json([
            'id' => $receipt->id,
            'receiptno' => $receipt->receiptno,
            'warehouse_id' => $receipt->warehouse_id,
            'poheader_id' => $receipt->poheader_id,
            'receiptdate' => $receipt->receiptdate ? $receipt->receiptdate->toIso8601String() : null,
            'receipttype' => $receipt->receipttype,
            'referenceno' => $receipt->referenceno,
            'documentno' => $receipt->documentno,
            'documentdate' => $receipt->documentdate ? $receipt->documentdate->toIso8601String() : null,
            'supplier_id' => $receipt->supplier_id,
            'supname' => $receipt->supname,
            'deliveryno' => $receipt->deliveryno,
            'trucker' => $receipt->trucker,
            'plateno' => $receipt->plateno,
            'cvno' => $receipt->cvno,
            'driver' => $receipt->driver,
            'arrivaldate' => $receipt->arrivaldate ? $receipt->arrivaldate->toIso8601String() : null,
            'unloadingstart' => $receipt->unloadingstart ? $receipt->unloadingstart->toIso8601String() : null,
            'unloadingfinish' => $receipt->unloadingfinish ? $receipt->unloadingfinish->toIso8601String() : null,
            'remarks' => $receipt->remarks,
            'recordsource' => $receipt->recordsource,
            'status' => $receipt->status,
            'createdby' => $receipt->createdby,
            'updatedby' => $receipt->updatedby,
            'createdate' => $receipt->created_at ? $receipt->created_at->toIso8601String() : null,
            'updatedate' => $receipt->updated_at ? $receipt->updated_at->toIso8601String() : null,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $receipt = WmReceiptheader::find($id);

        if (!$receipt) {
            return response()->json(['message' => 'Receipt not found'], 404);
        }

        $data = $request->all();
        $data['updatedby'] = $request->user()->name ?? 'API';

        $receipt->update($data);

        return response()->json([
            'id' => $receipt->id,
            'receiptno' => $receipt->receiptno,
            'warehouse_id' => $receipt->warehouse_id,
            'poheader_id' => $receipt->poheader_id,
            'receiptdate' => $receipt->receiptdate ? $receipt->receiptdate->toIso8601String() : null,
            'receipttype' => $receipt->receipttype,
            'referenceno' => $receipt->referenceno,
            'documentno' => $receipt->documentno,
            'documentdate' => $receipt->documentdate ? $receipt->documentdate->toIso8601String() : null,
            'supplier_id' => $receipt->supplier_id,
            'supname' => $receipt->supname,
            'deliveryno' => $receipt->deliveryno,
            'trucker' => $receipt->trucker,
            'plateno' => $receipt->plateno,
            'cvno' => $receipt->cvno,
            'driver' => $receipt->driver,
            'arrivaldate' => $receipt->arrivaldate ? $receipt->arrivaldate->toIso8601String() : null,
            'unloadingstart' => $receipt->unloadingstart ? $receipt->unloadingstart->toIso8601String() : null,
            'unloadingfinish' => $receipt->unloadingfinish ? $receipt->unloadingfinish->toIso8601String() : null,
            'remarks' => $receipt->remarks,
            'recordsource' => $receipt->recordsource,
            'status' => $receipt->status,
            'createdby' => $receipt->createdby,
            'updatedby' => $receipt->updatedby,
            'createdate' => $receipt->created_at ? $receipt->created_at->toIso8601String() : null,
            'updatedate' => $receipt->updated_at ? $receipt->updated_at->toIso8601String() : null,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
   public function confirm($id)
{
    $receipt = WmReceiptheader::find($id);

    if (!$receipt) {
        return response()->json(['message' => 'Receipt not found'], 404);
    }

    $receipt->status = 'C';
    $receipt->save();

    return response()->json(['message' => 'Receipt Closed']);
}
public function destroy($id)
{
    $receipt = WmReceiptheader::find($id);

    if (!$receipt) {
        return response()->json(['message' => 'Receipt not found'], 404);
    }

    $receipt->status = 'X';
    $receipt->save();

    return response()->json(['message' => 'Receipt deleted']);
}
}
