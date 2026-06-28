# WMS Database Reset & Audit Logging System

## Overview

This implementation provides a comprehensive database reset system with complete audit logging for the Warehouse Management System (WMS). It integrates a SQL Server stored procedure with Laravel services and controllers.

## Components Created

### 1. **AuditLog Model** ([AuditLog.php](app/Models/AuditLog.php))
- Fixed and enhanced to properly track audit trails
- Table: `core_audittrail`
- Methods:
  - `log()` - Static method to create audit entries
  - `getTransactionLogs()` - Retrieve logs by transaction type
  - `getUserLogs()` - Retrieve logs by user
  - `getTableLogs()` - Retrieve logs by affected table

### 2. **Stored Procedure** ([Migration: 2026_05_09_000001_create_sproc_wm_resetdatabase.php](database/migrations/2026_05_09_000001_create_sproc_wm_resetdatabase.php))

**Procedure Name:** `sproc_wm_resetdatabase`

**Parameters:**
- `@warehouse` (INT) - Warehouse ID
- `@resettype` (INT) - Type of reset (1-4)
- `@user` (VARCHAR(20)) - User performing the reset

**Reset Types:**

| Type | Name | Description |
|------|------|-------------|
| 1 | All Warehouse Transactions | Truncates all transaction tables across all warehouses |
| 2 | All Data - All Warehouses | Clears transactions + master data (locations, items) |
| 3 | Warehouse Transactions | Deletes transactions for specific warehouse only |
| 4 | Warehouse All Data | Deletes all data including locations for specific warehouse |

**Features:**
- Transaction support with ROLLBACK on error
- Automatic identity reset with DBCC CHECKIDENT
- Audit logging of each operation
- Error handling and reporting

### 3. **ResetService** ([Services/WMS/ResetService.php](app/Services/WMS/ResetService.php))

Handles business logic for database resets.

**Key Methods:**
```php
// Main reset method
ResetService::reset($warehouseId, $resetType, $user);

// Convenience methods
ResetService::resetWarehouseTransactions($warehouseId, $user);
ResetService::resetAllWarehouseTransactions($user);
ResetService::resetAllData($user);
ResetService::resetWarehouseAllData($warehouseId, $user);

// Audit retrieval
ResetService::getResetAuditLogs($user, $limit);
```

**Example Usage:**
```php
try {
    $result = ResetService::reset(1, 3, 'admin@example.com');
    // Returns: ['success' => true, 'message' => '...', 'data' => [...]]
} catch (Exception $e) {
    // Handle error
}
```

### 4. **ResetController** ([Controllers/WMS/system_management/ResetController.php](app/Http/Controllers/WMS/system_management/ResetController.php))

Provides REST API endpoints for reset operations.

**Endpoints:**

#### View Page
```
GET /wms/reset-transaction
```
Renders the Inertia reset transaction page.

#### Get Reset Types
```
GET /wms/reset-types
```
Returns available reset type descriptions.

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "All Warehouse Transactions",
      "description": "Reset all transactions..."
    },
    ...
  ]
}
```

#### Store (Perform Reset)
```
POST /wms/reset
```

**Request Body:**
```json
{
  "warehouse_id": 1,
  "reset_type": 3,
  "confirm": true
}
```

**Response Success (200):**
```json
{
  "success": true,
  "message": "Current warehouse transactions have been reset successfully.",
  "data": {
    "success": true,
    "message": "...",
    "warehouse_id": 1,
    "reset_type": 3,
    "user": "admin@example.com",
    "timestamp": "2026-05-09T12:34:56Z"
  }
}
```

**Response Error (422/500):**
```json
{
  "success": false,
  "message": "Reset operation failed: ...",
  "errors": {}
}
```

#### Get Reset Logs
```
GET /wms/reset-logs
Query Parameters:
  - user (optional) - Filter by user
  - limit (optional, default 50) - Number of records
```

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "LogDateTime": "2026-05-09T12:34:56Z",
      "LogTransaction": "RESET_DATABASE_SUCCESS",
      "LogUser": "admin@example.com",
      "CompName": "Warehouse Reset",
      "RecID": 1
    },
    ...
  ],
  "count": 10
}
```

#### Get Reset Status
```
GET /wms/reset-status
Query Parameters:
  - user (optional) - Filter by user
  - limit (optional, default 50) - Number of records
```
Returns the same format as reset-logs.

### 5. **AuditableWMS Trait** ([Traits/AuditableWMS.php](app/Traits/AuditableWMS.php))

Provides convenient methods for other WMS controllers to log operations.

**Usage in Controllers:**
```php
<?php

namespace App\Http\Controllers\WMS;

use App\Http\Controllers\Controller;
use App\Traits\AuditableWMS;

class InventoryController extends Controller
{
    use AuditableWMS;

    public function store(Request $request)
    {
        // Create inventory...
        $inventory = Inventory::create($request->validated());

        // Log the creation
        $this->logCreate('wm_inventory', $inventory->id, $request->all());

        return response()->json(['success' => true, 'data' => $inventory]);
    }

    public function update(Request $request, $id)
    {
        $inventory = Inventory::findOrFail($id);
        $oldData = $inventory->toArray();

        // Update inventory...
        $inventory->update($request->validated());

        // Log the update
        $this->logUpdate('wm_inventory', $id, $oldData, $inventory->fresh()->toArray());

        return response()->json(['success' => true, 'data' => $inventory]);
    }

    public function destroy($id)
    {
        $inventory = Inventory::findOrFail($id);
        $oldData = $inventory->toArray();

        // Delete inventory...
        $inventory->delete();

        // Log the deletion
        $this->logDelete('wm_inventory', $id, $oldData);

        return response()->json(['success' => true]);
    }
}
```

**Available Methods:**
- `logCreate($table, $recordId, $data)` - Log creation
- `logUpdate($table, $recordId, $oldData, $newData)` - Log update
- `logDelete($table, $recordId, $data)` - Log deletion
- `logAudit($action, $table, $recordId, $oldValues, $newValues)` - Generic log
- `getAuditLogs($table, $limit)` - Retrieve table logs
- `getRecordAuditLogs($table, $recordId, $limit)` - Retrieve specific record logs

## Installation & Migration

### 1. Run the migration:
```bash
php artisan migrate
```

This will:
- Create the stored procedure in the database
- Register it with SQL Server

### 2. Verify the procedure:
```sql
-- Check if procedure exists
SELECT * FROM INFORMATION_SCHEMA.ROUTINES 
WHERE ROUTINE_NAME = 'sproc_wm_resetdatabase';

-- List all tables affected
SELECT * FROM INFORMATION_SCHEMA.TABLES 
WHERE TABLE_SCHEMA = 'dbo' 
AND TABLE_NAME LIKE 'wm_%';
```

## Security Considerations

### Database Permissions
The stored procedure requires:
- `ALTER` permission on affected tables
- `EXECUTE` permission (granted automatically)
- Proper backup before running reset types 2 and 4

### Authorization
Add middleware to ResetController routes to restrict access:

```php
// In routes/wms.php
Route::post('/reset', [ResetController::class, 'store'])
    ->middleware('auth', 'role:admin,warehouse_manager')
    ->name('reset.store');
```

### Audit Trail
All reset operations are automatically logged with:
- Timestamp
- User who performed the reset
- Type of reset
- Warehouse affected
- Success/failure status

## Rollback Procedure

If you need to remove the reset functionality:

```bash
php artisan migrate:rollback --step=1
```

This will drop the stored procedure from the database.

## Integration with Other Controllers

To integrate audit logging into existing WMS controllers:

1. **Add the trait to your controller:**
```php
use App\Traits\AuditableWMS;

class YourController extends Controller {
    use AuditableWMS;
```

2. **Log operations in your methods:**
```php
public function store(Request $request) {
    $record = Model::create($request->validated());
    $this->logCreate('table_name', $record->id, $request->all());
}

public function update(Request $request, $id) {
    $oldData = Model::find($id)->toArray();
    Model::find($id)->update($request->validated());
    $this->logUpdate('table_name', $id, $oldData, Model::find($id)->toArray());
}
```

## Database Audit Trail Schema

### core_audittrail Table

```sql
CREATE TABLE core_audittrail (
    id BIGINT PRIMARY KEY IDENTITY,
    LogDateTime DATETIME NULL,
    LogTransaction VARCHAR(191) NULL,
    LogUser VARCHAR(100) NULL,
    CompName VARCHAR(100) NULL,
    RecID BIGINT UNSIGNED NULL,
    -- Indexes
    INDEX idx_LogDateTime (LogDateTime),
    INDEX idx_LogUser (LogUser),
    INDEX idx_LogTransaction (LogTransaction),
    INDEX idx_RecID (RecID)
);
```

## API Testing Examples

### Using cURL

```bash
# Get reset types
curl -X GET "http://localhost/wms/reset-types" \
  -H "Accept: application/json"

# Perform reset (Type 3 - Warehouse transactions)
curl -X POST "http://localhost/wms/reset" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "warehouse_id": 1,
    "reset_type": 3,
    "confirm": true
  }'

# Get reset logs
curl -X GET "http://localhost/wms/reset-logs?user=admin@example.com&limit=20" \
  -H "Accept: application/json"
```

### Using JavaScript/Fetch

```javascript
// Perform reset
async function performReset() {
  const response = await fetch('/wms/reset', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      warehouse_id: 1,
      reset_type: 3,
      confirm: true
    })
  });
  
  const data = await response.json();
  console.log(data);
}

// Get reset logs
async function getResetLogs() {
  const response = await fetch('/wms/reset-logs?limit=50');
  const data = await response.json();
  console.log(data);
}
```

## Troubleshooting

### Procedure not found error
**Solution:** Run migration again
```bash
php artisan migrate
```

### Permission denied errors
**Solution:** Verify SQL Server permissions for the application user

### Cannot truncate table (Foreign Key constraint)
**Solution:** The procedure handles this by using DELETE for tables with constraints. Verify foreign key relationships.

### Transaction tables not cleared
**Solution:** Check reset_type parameter - types 3 & 4 require warehouse_id

## Files Modified/Created

1. ✅ `app/Models/AuditLog.php` - Fixed and enhanced
2. ✅ `database/migrations/2026_05_09_000001_create_sproc_wm_resetdatabase.php` - New
3. ✅ `app/Services/WMS/ResetService.php` - New
4. ✅ `app/Http/Controllers/WMS/system_management/ResetController.php` - Updated
5. ✅ `app/Traits/AuditableWMS.php` - New
6. ✅ `routes/wms.php` - Updated with reset endpoints

## Next Steps

1. Update your Inertia Vue component for the reset UI
2. Add authorization middleware to protect reset endpoints
3. Integrate AuditableWMS trait into other WMS controllers
4. Create dashboard views for audit log visualization
5. Set up alerts/notifications for reset operations
