<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

trait AuditableWMS
{
    /**
     * Log an audit trail entry for WMS operations
     *
     * @param string $action - The action performed (CREATE, UPDATE, DELETE, etc.)
     * @param string $table - The table name affected
     * @param mixed $recordId - The record ID affected
     * @param array|null $oldValues - Old values before update
     * @param array|null $newValues - New values after update
     * @return AuditLog
     */
    protected function logAudit($action, $table, $recordId = null, $oldValues = null, $newValues = null)
    {
        $user = Auth::check() ? Auth::user()->email : 'System';

        $logData = [
            'LogDateTime' => now(),
            'LogTransaction' => $action,
            'CompName' => $table,
            'RecID' => $recordId,
            'LogUser' => $user,
        ];

        return AuditLog::create($logData);
    }

    /**
     * Log a CREATE action
     */
    protected function logCreate($table, $recordId, $data = null)
    {
        return $this->logAudit('CREATE', $table, $recordId, null, $data);
    }

    /**
     * Log an UPDATE action
     */
    protected function logUpdate($table, $recordId, $oldData = null, $newData = null)
    {
        return $this->logAudit('UPDATE', $table, $recordId, $oldData, $newData);
    }

    /**
     * Log a DELETE action
     */
    protected function logDelete($table, $recordId, $data = null)
    {
        return $this->logAudit('DELETE', $table, $recordId, $data, null);
    }

    /**
     * Get audit logs for a specific table
     */
    protected function getAuditLogs($table, $limit = 50)
    {
        return AuditLog::where('CompName', $table)
            ->latest('LogDateTime')
            ->limit($limit)
            ->get();
    }

    /**
     * Get audit logs for a specific record
     */
    protected function getRecordAuditLogs($table, $recordId, $limit = 50)
    {
        return AuditLog::where('CompName', $table)
            ->where('RecID', $recordId)
            ->latest('LogDateTime')
            ->limit($limit)
            ->get();
    }
}
