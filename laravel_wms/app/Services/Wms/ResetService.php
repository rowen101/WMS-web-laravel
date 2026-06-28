<?php

namespace App\Services\WMS;

use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Exception;

class ResetService
{
    /**
     * Reset Types:
     * 1 = All warehouse transactions
     * 2 = All warehouses including managed data
     * 3 = Current warehouse transactions only
     * 4 = Current warehouse including locations data
     */

    const RESET_TYPE_ALL_WAREHOUSE_TRANSACTIONS = 1;
    const RESET_TYPE_ALL_DATA_ALL_WAREHOUSES = 2;
    const RESET_TYPE_WAREHOUSE_TRANSACTIONS = 3;
    const RESET_TYPE_WAREHOUSE_ALL_DATA = 4;

    /**
     * Reset warehouse database
     *
     * @param int $warehouseId - Warehouse ID
     * @param int $resetType - Type of reset (1-4)
     * @param string|null $user - User performing the reset
     * @return array - Result of the operation
     */
    public static function reset($warehouseId, $resetType, $user = null)
    {
        try {
            if (!$user) {
                $user = Auth::check() ? Auth::user()->email : 'System';
            }

            // Validate reset type
            if (!in_array($resetType, [1, 2, 3, 4])) {
                throw new Exception("Invalid reset type. Must be 1, 2, 3, or 4.");
            }

            // Validate warehouse ID for type 3 and 4
            if (in_array($resetType, [3, 4]) && $warehouseId <= 0) {
                throw new Exception("Warehouse ID is required for reset types 3 and 4.");
            }

            // Execute the stored procedure
            DB::statement('CALL sproc_wm_resetdatabase(?, ?, ?)', [
                $warehouseId,
                $resetType,
                $user
            ]);

            // Log success
            AuditLog::log(
                'RESET_DATABASE_SUCCESS',
                'Database Reset',
                $warehouseId,
                $user
            );

            return [
                'success' => true,
                'message' => self::getResetTypeMessage($resetType),
                'warehouse_id' => $warehouseId,
                'reset_type' => $resetType,
                'user' => $user,
                'timestamp' => now()
            ];

        } catch (Exception $e) {
            // Log failure
            AuditLog::log(
                'RESET_DATABASE_FAILED',
                'Database Reset',
                $warehouseId,
                $user
            );

            throw $e;
        }
    }

    /**
     * Get warehouse transactions reset info
     * @return array
     */
    public static function resetWarehouseTransactions($warehouseId, $user = null)
    {
        return self::reset($warehouseId, self::RESET_TYPE_WAREHOUSE_TRANSACTIONS, $user);
    }

    /**
     * Get all warehouse transactions reset info
     * @return array
     */
    public static function resetAllWarehouseTransactions($user = null)
    {
        return self::reset(0, self::RESET_TYPE_ALL_WAREHOUSE_TRANSACTIONS, $user);
    }

    /**
     * Get all data reset info
     * @return array
     */
    public static function resetAllData($user = null)
    {
        return self::reset(0, self::RESET_TYPE_ALL_DATA_ALL_WAREHOUSES, $user);
    }

    /**
     * Get warehouse all data reset info
     * @return array
     */
    public static function resetWarehouseAllData($warehouseId, $user = null)
    {
        return self::reset($warehouseId, self::RESET_TYPE_WAREHOUSE_ALL_DATA, $user);
    }

    /**
     * Get reset type message
     *
     * @param int $resetType
     * @return string
     */
    public static function getResetTypeMessage($resetType)
    {
        switch ($resetType) {
            case 1:
                return 'All warehouse transactions have been reset successfully.';
            case 2:
                return 'All data across all warehouses has been reset successfully.';
            case 3:
                return 'Current warehouse transactions have been reset successfully.';
            case 4:
                return 'Current warehouse data including locations has been reset successfully.';
            default:
                return 'Database reset completed successfully.';
        }
    }

    /**
     * Get audit logs for reset operations
     *
     * @param string|null $user
     * @param int|null $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getResetAuditLogs($user = null, $limit = 50)
    {
        $query = AuditLog::whereIn('LogTransaction', [
            'RESET_DATABASE_SUCCESS',
            'RESET_DATABASE_FAILED',
            'RESET_DATABASE_TYPE_1',
            'RESET_DATABASE_TYPE_2',
            'RESET_DATABASE_TYPE_3',
            'RESET_DATABASE_TYPE_4',
        ]);

        if ($user) {
            $query->where('LogUser', $user);
        }

        return $query->latest('LogDateTime')->limit($limit)->get();
    }
}
