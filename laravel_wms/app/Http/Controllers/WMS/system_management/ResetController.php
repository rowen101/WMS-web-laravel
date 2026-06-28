<?php

namespace App\Http\Controllers\WMS\system_management;

use App\Http\Controllers\Controller;
use App\Models\Core\Audit;

use App\Services\WMS\ResetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ResetController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display reset transaction page
     */
    public function index()
    {
        return Inertia::render('WMS/system-admin/reset-transaction/index');
    }

    /**
     * Store (perform) database reset
     *
     * POST /api/wms/reset
     * Body: {
     *   warehouse_id: int,
     *   reset_type: int (1-4),
     *   confirm: boolean
     * }
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'warehouse_id' => 'required|integer|min:0',
                'reset_type' => 'required|integer|in:1,2,3,4',
                'confirm' => 'required|boolean|accepted',
            ]);

            // Additional validation for reset types that require warehouse_id
            if (in_array($validated['reset_type'], [3, 4]) && $validated['warehouse_id'] <= 0) {
                throw ValidationException::withMessages([
                    'warehouse_id' => 'Warehouse ID is required for this reset type.'
                ]);
            }

            $user = Auth::user()->email ?? Auth::user()->name ?? 'System';

            // Perform the reset
            $result = ResetService::reset(
                $validated['warehouse_id'],
                $validated['reset_type'],
                $user
            );

            Audit::create([
                'user_type' => get_class(Auth::user()),
                'user_id' => Auth::id(),
                'event' => 'reset',
                'auditable_type' => ResetService::class,
                'auditable_id' => null,
                'new_values' => json_encode([
                    'warehouse_id' => $validated['warehouse_id'],
                    'reset_type' => $validated['reset_type'],
                    'performed_by' => $user,
                    'result' => $result['message']
                ]),
                'url' => request()->fullUrl(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'data' => $result
            ], 200);

        } catch (ValidationException $e) {


            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Reset operation failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update/Get reset status and audit logs
     *
     * GET /api/wms/reset/{id}
     */
    public function update(Request $request)
    {
        try {
            $validated = $request->validate([
                'user' => 'nullable|string',
                'limit' => 'nullable|integer|min:1|max:100',
            ]);

            $logs = ResetService::getResetAuditLogs(
                $validated['user'] ?? null,
                $validated['limit'] ?? 50
            );

            return response()->json([
                'success' => true,
                'data' => $logs,
                'count' => $logs->count()
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch reset logs: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get reset history/audit logs
     *
     * GET /api/wms/reset-logs
     */
    public function logs(Request $request)
    {
        try {
            $validated = $request->validate([
                'user' => 'nullable|string',
                'limit' => 'nullable|integer|min:1|max:100',
            ]);

            $logs = ResetService::getResetAuditLogs(
                $validated['user'] ?? null,
                $validated['limit'] ?? 50
            );

            return response()->json([
                'success' => true,
                'data' => $logs,
                'count' => $logs->count()
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch reset logs: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get reset type descriptions
     *
     * GET /api/wms/reset-types
     */
    public function getResetTypes()
    {
        return response()->json([
            'success' => true,
            'data' => [
                [
                    'id' => 1,
                    'name' => 'All Warehouse Transactions',
                    'description' => 'Reset all transactions across all warehouses. Clears: labels, inventory, movements, dispatch, issuance, receipt, and purchase orders.',
                ],
                [
                    'id' => 2,
                    'name' => 'All Data - All Warehouses',
                    'description' => 'Complete reset including master data. Also removes: locations and item masters.',
                ],
                [
                    'id' => 3,
                    'name' => 'Warehouse Transactions Only',
                    'description' => 'Reset transactions for a specific warehouse only. Preserves master data.',
                ],
                [
                    'id' => 4,
                    'name' => 'Warehouse - All Data',
                    'description' => 'Reset all data for a specific warehouse including locations. Preserves item masters.',
                ]
            ]
        ], 200);
    }
}
