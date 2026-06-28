<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wms\WmSupplier;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ApiSupplierController extends Controller
{
    /**
     * Get active suppliers list
     */
    public function index(Request $request): JsonResponse
    {
        $warehouseId = $request->user()->warehouse_id;

        $query = WmSupplier::where('isactive', 1)
            ->select('id', 'supcode', 'supname');
            
        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $suppliers = $query->orderBy('supname')->get();

        return response()->json($suppliers);
    }
}
