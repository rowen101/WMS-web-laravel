<?php

namespace App\Utilities;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

/**
 * Audit Utilities Helper
 * 
 * Provides utility methods for common audit operations
 * across the WMS system
 */
class AuditUtil
{
    /**
     * Create a quick audit log entry
     * 
     * @param string $action
     * @param string $table
     * @param mixed $recordId
     * @param string|null $user
     * @return AuditLog
     */
    public static function log($action, $table, $recordId = null, $user = null)
    {
        return AuditLog::log($action, $table, $recordId, $user);
    }

    /**
     * Get audit logs with advanced filtering
     * 
     * @param array $filters [
     *   'table' => 'table_name',
     *   'user' => 'user@email.com',
     *   'action' => 'CREATE|UPDATE|DELETE',
     *   'record_id' => 123,
     *   'start_date' => '2026-05-01',
     *   'end_date' => '2026-05-31',
     *   'limit' => 50
     * ]
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getAuditLogs($filters = [])
    {
        $query = AuditLog::query();

        if (!empty($filters['table'])) {
            $query->where('CompName', $filters['table']);
        }

        if (!empty($filters['user'])) {
            $query->where('LogUser', $filters['user']);
        }

        if (!empty($filters['action'])) {
            $query->where('LogTransaction', $filters['action']);
        }

        if (!empty($filters['record_id'])) {
            $query->where('RecID', $filters['record_id']);
        }

        if (!empty($filters['start_date'])) {
            $query->where('LogDateTime', '>=', Carbon::parse($filters['start_date'])->startOfDay());
        }

        if (!empty($filters['end_date'])) {
            $query->where('LogDateTime', '<=', Carbon::parse($filters['end_date'])->endOfDay());
        }

        $limit = $filters['limit'] ?? 50;
        return $query->latest('LogDateTime')->limit($limit)->get();
    }

    /**
     * Get audit summary statistics
     * 
     * @param string|null $table - Optional: filter by table
     * @param string|null $startDate - Optional: start date
     * @param string|null $endDate - Optional: end date
     * @return array
     */
    public static function getAuditSummary($table = null, $startDate = null, $endDate = null)
    {
        $query = AuditLog::query();

        if ($table) {
            $query->where('CompName', $table);
        }

        if ($startDate) {
            $query->where('LogDateTime', '>=', Carbon::parse($startDate)->startOfDay());
        }

        if ($endDate) {
            $query->where('LogDateTime', '<=', Carbon::parse($endDate)->endOfDay());
        }

        $summary = [
            'total_actions' => $query->count(),
            'by_action' => $query->groupBy('LogTransaction')
                ->selectRaw('LogTransaction, COUNT(*) as count')
                ->pluck('count', 'LogTransaction')
                ->toArray(),
            'by_user' => $query->groupBy('LogUser')
                ->selectRaw('LogUser, COUNT(*) as count')
                ->pluck('count', 'LogUser')
                ->toArray(),
            'by_table' => $query->groupBy('CompName')
                ->selectRaw('CompName, COUNT(*) as count')
                ->pluck('count', 'CompName')
                ->toArray(),
            'last_action_at' => $query->max('LogDateTime'),
        ];

        return $summary;
    }

    /**
     * Get user activity
     * 
     * @param string $user - User email or ID
     * @param int|null $days - Optional: limit to last N days
     * @param int $limit - Number of records
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getUserActivity($user, $days = null, $limit = 100)
    {
        $query = AuditLog::where('LogUser', $user);

        if ($days) {
            $query->where('LogDateTime', '>=', Carbon::now()->subDays($days));
        }

        return $query->latest('LogDateTime')->limit($limit)->get();
    }

    /**
     * Get activity on a specific record
     * 
     * @param string $table
     * @param mixed $recordId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getRecordActivity($table, $recordId)
    {
        return AuditLog::where('CompName', $table)
            ->where('RecID', $recordId)
            ->latest('LogDateTime')
            ->get();
    }

    /**
     * Get recent changes
     * 
     * @param int $minutes - Minutes back to check
     * @param int $limit - Number of records
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getRecentChanges($minutes = 60, $limit = 50)
    {
        return AuditLog::where('LogDateTime', '>=', Carbon::now()->subMinutes($minutes))
            ->latest('LogDateTime')
            ->limit($limit)
            ->get();
    }

    /**
     * Export audit logs to CSV
     * 
     * @param array $filters - Same as getAuditLogs filters
     * @param string|null $filename - Optional: custom filename
     * @return string - CSV content
     */
    public static function exportToCSV($filters = [], $filename = null)
    {
        $logs = self::getAuditLogs($filters);
        
        if (!$filename) {
            $filename = 'audit_logs_' . now()->format('Y-m-d_H-i-s') . '.csv';
        }

        $csvContent = "ID,DateTime,Action,User,Table,RecordID\n";

        foreach ($logs as $log) {
            $csvContent .= implode(',', [
                $log->id,
                $log->LogDateTime,
                $log->LogTransaction,
                $log->LogUser,
                $log->CompName,
                $log->RecID,
            ]) . "\n";
        }

        return $csvContent;
    }

    /**
     * Get unused record IDs (records not present in main table)
     * 
     * @param string $table - Table name
     * @param string $mainTable - Main table to check against
     * @param int $limit
     * @return array
     */
    public static function getOrphanedRecords($table, $mainTable, $limit = 50)
    {
        // Get record IDs from audit log
        $auditRecords = AuditLog::where('CompName', $table)
            ->pluck('RecID')
            ->unique()
            ->toArray();

        // This is a reference method - actual implementation depends on your table structure
        return [
            'audit_records_count' => count($auditRecords),
            'sample_record_ids' => array_slice($auditRecords, 0, $limit),
        ];
    }

    /**
     * Purge old audit logs
     * 
     * @param int $days - Delete logs older than N days
     * @return int - Number of records deleted
     */
    public static function purgeOldLogs($days = 90)
    {
        $cutoffDate = Carbon::now()->subDays($days);
        
        return AuditLog::where('LogDateTime', '<', $cutoffDate)->delete();
    }

    /**
     * Archive audit logs to a separate table or file
     * 
     * @param int $days - Archive logs older than N days
     * @return array - Archive summary
     */
    public static function archiveLogs($days = 90)
    {
        $cutoffDate = Carbon::now()->subDays($days);
        
        $logsToArchive = AuditLog::where('LogDateTime', '<', $cutoffDate)
            ->get();

        $count = $logsToArchive->count();

        if ($count > 0) {
            // Here you would implement archiving logic
            // For example: save to a separate archive table or export to file
            
            // Create archive filename
            $archiveFilename = storage_path("audit_archives/audit_archive_" . now()->format('Y-m-d_H-i-s') . ".json");
            
            // Ensure directory exists
            if (!file_exists(dirname($archiveFilename))) {
                mkdir(dirname($archiveFilename), 0755, true);
            }

            // Save to file
            file_put_contents($archiveFilename, $logsToArchive->toJson());

            return [
                'success' => true,
                'archived_count' => $count,
                'archived_to' => $archiveFilename,
                'date_range' => [
                    'oldest' => $logsToArchive->min('LogDateTime'),
                    'newest' => $logsToArchive->max('LogDateTime'),
                ],
            ];
        }

        return [
            'success' => true,
            'archived_count' => 0,
            'message' => 'No logs to archive',
        ];
    }

    /**
     * Get audit statistics for dashboard
     * 
     * @return array
     */
    public static function getDashboardStats()
    {
        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();

        return [
            'today' => [
                'total_actions' => AuditLog::whereDate('LogDateTime', $today)->count(),
                'by_action' => AuditLog::whereDate('LogDateTime', $today)
                    ->groupBy('LogTransaction')
                    ->selectRaw('LogTransaction, COUNT(*) as count')
                    ->pluck('count', 'LogTransaction')
                    ->toArray(),
            ],
            'this_month' => [
                'total_actions' => AuditLog::where('LogDateTime', '>=', $thisMonth)->count(),
                'by_action' => AuditLog::where('LogDateTime', '>=', $thisMonth)
                    ->groupBy('LogTransaction')
                    ->selectRaw('LogTransaction, COUNT(*) as count')
                    ->pluck('count', 'LogTransaction')
                    ->toArray(),
            ],
            'total_records' => AuditLog::count(),
            'unique_users' => AuditLog::distinct('LogUser')->count(),
            'unique_tables' => AuditLog::distinct('CompName')->count(),
        ];
    }
}
