<?php

namespace App\Http\Controllers;

use App\Models\CoreTransactionCode;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CoreTransactionCodeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = CoreTransactionCode::query();

        // Filter by transaction_name if provided
        if ($request->has('transaction_name')) {
            $query->where('transaction_name', $request->transaction_name);
        }

        // Filter by identitycode if provided
        if ($request->has('identitycode')) {
            $query->where('identitycode', $request->identitycode);
        }

        // Filter by active status
        if ($request->has('active_only') && $request->active_only) {
            $query->active();
        }

        $transactionCodes = $query->orderBy('sortorder')->get();

        return response()->json([
            'success' => true,
            'data' => $transactionCodes
        ]);
    }

    /**
     * Get FRMS transaction types for dropdown
     */
    public function getFrmsTypes(): JsonResponse
    {
        $frmsTypes = CoreTransactionCode::bytransaction_name('FRMS-Transtype')
            ->active()
            ->orderBy('sortorder')
            ->get(['id', 'description']);

        return response()->json([
            'success' => true,
            'data' => $frmsTypes
        ]);
    }
    public function getFrmsFrequincy(): JsonResponse
    {
        $frmsTypes = CoreTransactionCode::bytransaction_name('FRMS-Frequency')
            ->active()
            ->orderBy('sortorder')
            ->get(['id', 'description']);

        return response()->json([
            'success' => true,
            'data' => $frmsTypes
        ]);
    }
    public function getFrmsVat(): JsonResponse
    {
        $frmsTypes = CoreTransactionCode::bytransaction_name('FRMS-Vat')
            ->active()
            ->orderBy('sortorder')
            ->get(['id', 'description', 'trans_value']);

        return response()->json([
            'success' => true,
            'data' => $frmsTypes
        ]);
    }

       public function getFrmsAccountCode(): JsonResponse
    {
        $frmsTypes = CoreTransactionCode::bytransaction_name('FRMS-Account-Code')
            ->active()
            ->orderBy('sortorder')
            ->get(['id', 'description', 'identitycode']);

        return response()->json([
            'success' => true,
            'data' => $frmsTypes
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'transaction_name' => 'required|string|max:255',
            'transaction_key' => 'required|string|max:255',
            'identitycode' => 'required|string|max:255',
            'trans_value' => 'integer|min:0',
            'description' => 'nullable|string',
            'sortorder' => 'integer|min:0',
            'isactive' => 'boolean',
            'createdby' => 'nullable|string|max:255'
        ]);

        $transactionCode = CoreTransactionCode::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Transaction code created successfully',
            'data' => $transactionCode
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(CoreTransactionCode $coreTransactionCode): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $coreTransactionCode
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, CoreTransactionCode $coreTransactionCode): JsonResponse
    {
        $validated = $request->validate([
            'transaction_name' => 'required|string|max:255',
            'transaction_key' => 'required|string|max:255',
            'identitycode' => 'required|string|max:255',
            'trans_value' => 'required|string|max:255',
            'description' => 'nullable|string',
            'sortorder' => 'integer|min:0',
            'isactive' => 'boolean',
            'updatedby' => 'nullable|string|max:255'
        ]);

        $coreTransactionCode->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Transaction code updated successfully',
            'data' => $coreTransactionCode
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(CoreTransactionCode $coreTransactionCode): JsonResponse
    {
        $coreTransactionCode->delete();

        return response()->json([
            'success' => true,
            'message' => 'Transaction code deleted successfully'
        ]);
    }
}
