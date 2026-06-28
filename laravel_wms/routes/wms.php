<?php

use App\Http\Controllers\Admin\CoreUsersController;
use App\Http\Controllers\WMS\Ai\ChatbotController;
use App\Http\Controllers\WMS\DashboardController;
use App\Http\Controllers\WMS\Import\ImportCustomerController;
use App\Http\Controllers\WMS\Import\ImportInvController;
use App\Http\Controllers\WMS\Import\ImportItemMasterController;
use App\Http\Controllers\WMS\Import\ImportLocationController;
use App\Http\Controllers\WMS\Inbound\BatchTaggingController;
use App\Http\Controllers\WMS\Inbound\BatchTagPicklistController;
use App\Http\Controllers\WMS\Inbound\CancelBatchTagController;
use App\Http\Controllers\WMS\Inbound\CancelLabelingController;
use App\Http\Controllers\WMS\Inbound\ConfirmBatchTagController;
use App\Http\Controllers\WMS\Inbound\ConfirmLabelingController;
use App\Http\Controllers\WMS\Inbound\InvInController;
use App\Http\Controllers\WMS\Inbound\LabelingController;
use App\Http\Controllers\WMS\Inbound\LabelingPicklistController;
use App\Http\Controllers\WMS\Inbound\PODetailsController;
use App\Http\Controllers\WMS\Inbound\POHeaderController;
use App\Http\Controllers\WMS\Inbound\PurchaseOrderController;
use App\Http\Controllers\WMS\Inbound\PutAwayController;
use App\Http\Controllers\WMS\Inbound\PutAwayPicklistController;
use App\Http\Controllers\WMS\Inbound\ReceiptController;
use App\Http\Controllers\WMS\InventoryController;
use App\Http\Controllers\WMS\Movement\MovementController;
use App\Http\Controllers\WMS\Outbound\AllocateInventoryController;
use App\Http\Controllers\WMS\Outbound\CancelIssuanceAllocationController;
use App\Http\Controllers\WMS\outbound\DisptachController;
use App\Http\Controllers\WMS\outbound\InvOutController;
use App\Http\Controllers\WMS\Outbound\IssuancePickConfirmController;
use App\Http\Controllers\WMS\Outbound\IssuancePicklistController;
use App\Http\Controllers\WMS\Outbound\IssuanceRequestController;
use App\Http\Controllers\WMS\Outbound\IssuanceShipoutCancelController;
use App\Http\Controllers\WMS\Outbound\IssuanceShipoutConfirmController;
use App\Http\Controllers\WMS\OutboundController;
use App\Http\Controllers\WMS\Storage\ReplenishController;
use App\Http\Controllers\WMS\Storage\StockTransferController;
use App\Http\Controllers\WMS\system_management\ResetController;
use App\Http\Controllers\WMS\system_management\UserWarehouseController;
use App\Http\Controllers\WMS\system_management\WmMenuController;
use App\Http\Controllers\WMS\system_management\WmPrinterController;
use App\Http\Controllers\WMS\system_management\WmPrintingLayoutController;
use App\Http\Controllers\WMS\system_management\WmUsersController;
use App\Http\Controllers\WMS\system_management\WmWarehouseController;
use App\Http\Controllers\WMS\SystemManagementController;
use App\Http\Controllers\WMS\utility\InvMaintenanceController;
use App\Http\Controllers\WMS\WarehouseController;
use App\Http\Controllers\WMS\wm\CustomerController;
use App\Http\Controllers\WMS\wm\ItemMasterController;
use App\Http\Controllers\WMS\Wm\LocationController;
use App\Http\Controllers\WMS\Wm\LocationGroupController;
use App\Http\Controllers\WMS\Wm\PalletSeriesController;
use App\Http\Controllers\WMS\wm\RoomController;
use App\Http\Controllers\WMS\Wm\SupplierController;
use App\Http\Controllers\WMS\wm\TruckerController;
use App\Http\Controllers\WMS\wm\TruckTypeController;
use App\Http\Controllers\WMS\Wm\UomController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;


/*
|--------------------------------------------------------------------------
| WMS Routes
|--------------------------------------------------------------------------
|
| Here is where you can register WMS routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/



Route::prefix('admin')->name('admin.')->middleware(['auth', 'wms', 'check.tenure'])->group(function () {
    Route::resource('user', CoreUsersController::class);
    Route::get('menus', [CoreUsersController::class, 'getMenus']);
    Route::get('user/{userId}/menus', [CoreUsersController::class, 'getUserMenuPermissions']);
    Route::post('user/{userId}/menus', [CoreUsersController::class, 'saveUserMenuPermissions']);
    Route::get('role/{roleId}/menus', [CoreUsersController::class, 'getRoleMenuPermissions']);
    Route::post('role/{roleId}/menus', [CoreUsersController::class, 'saveRoleMenuPermissions']);
});

Route::prefix('wms')->name('wms.')->middleware(['auth', 'wms'])->group(function () {

       Route::post('/acknowledge-tenure-warning', function () {
    if (Auth::check()) {
        session()->put('tenure_warning_acknowledged', true);
        return response()->json(['success' => true]);
    }
    return response()->json(['success' => false, 'message' => 'Not authenticated'], 401);
})->middleware(['auth']);
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('dashboard/data', [DashboardController::class, 'getDashboard'])->name('dashboard.data');
    Route::get('dashboard/inventory-summary', [DashboardController::class, 'getInventorySummary'])->name('dashboard.inventory-summary');
    Route::get('dashboard/recent-movements', [DashboardController::class, 'getRecentMovements'])->name('dashboard.recent-movements');
    Route::get('dashboard/pending-pos', [DashboardController::class, 'getPendingPOs'])->name('dashboard.pending-pos');
    Route::get('dashboard/low-stock-items', [DashboardController::class, 'getLowStockItems'])->name('dashboard.low-stock-items');
    Route::get('dashboard/warehouse-stats', [DashboardController::class, 'getWarehouseStats'])->name('dashboard.warehouse-stats');
    Route::get('dashboard/stock-aging-analysis', [DashboardController::class, 'getStockAgingAnalysis'])->name('dashboard.stock-aging-analysis');


    // KPI Routes
    Route::get('dashboard/kpis', [DashboardController::class, 'getWarehouseKpis'])->name('dashboard.kpis');
    Route::get('dashboard/latest-kpi', [DashboardController::class, 'getLatestKpi'])->name('dashboard.latest-kpi');
    Route::get('dashboard/kpi-trends', [DashboardController::class, 'getKpiTrends'])->name('dashboard.kpi-trends');
    Route::get('dashboard/kpi-summary', [DashboardController::class, 'getKpiSummary'])->name('dashboard.kpi-summary');

    Route::prefix('ai/chat')->name('ai.chat.')->group(function () {
        Route::get('chatbot', [ChatbotController::class, 'index'])->name('chatbot');
        Route::get('latest', [ChatbotController::class, 'latest'])->name('latest');
        Route::get('lookup', [ChatbotController::class, 'lookup'])->name('lookup');
        Route::get('artifacts/{artifact}', [ChatbotController::class, 'artifact'])->name('artifacts.show');
        Route::post('reset', [ChatbotController::class, 'reset'])->name('reset');
        Route::post('message', [ChatbotController::class, 'message'])->name('message');
    });


    // PO

    Route::get('po-headers', [PurchaseOrderController::class, 'index'])->name('po-headers.index');
    Route::get('/warehouses/{id}/settings', [WarehouseController::class, 'getSettings']);
    Route::put('/warehouses/{warehouseId}/settings/{settingId}', [WarehouseController::class, 'updateSetting']);
    // Warehouse management
    Route::resource('/appsettings', SystemManagementController::class);
    Route::resource('/users', WmUsersController::class);
    Route::resource('/menu', WmMenuController::class);
    Route::resource('/user-warehouse-access', UserWarehouseController::class);

    Route::get('/warehouses/latest', [WmWarehouseController::class, 'getLatestWarehouse']);
    Route::get('/warehouses/{id}/settings', [WmWarehouseController::class, 'getSettings']);
    Route::post('/warehouses/{id}/settings', [WmWarehouseController::class, 'saveSettings']);
    Route::resource('/warehouses', WmWarehouseController::class);
    Route::resource('/printinglayout', WmPrintingLayoutController::class)->only(['index', 'store', 'update']);
    Route::get('printer/system-printers', [WmPrinterController::class, 'getSystemPrinters'])->name('printer.system-printers');
    Route::resource('/printer', WmPrinterController::class);

    // System Management (Application Settings)
    Route::prefix('system-management')->name('system-management.')->group(function () {
        Route::get('/', [SystemManagementController::class, 'index'])->name('index');
        Route::post('/', [SystemManagementController::class, 'store'])->name('store');
        Route::get('settings', [SystemManagementController::class, 'getSettings'])->name('get-settings');
    });

    // User warehouse access details
    Route::get('/user-warehouse-access/{userId}/warehouses', [UserWarehouseController::class, 'getUserWarehouses']);

    // Update user warehouse access selections
    Route::post('/user-warehouse-access/{userId}/warehouse-access', [UserWarehouseController::class, 'updateWarehouseAccess']);
    // Received Shipments
    Route::resource('/inbound/receive-shipments', ReceiptController::class);

    // Reset Transaction Routes
    Route::get('/reset-transaction', [ResetController::class, 'index'])->name('reset.transaction');
    Route::post('/reset', [ResetController::class, 'store'])->name('reset.store');
    Route::get('/reset-logs', [ResetController::class, 'logs'])->name('reset.logs');
    Route::get('/reset-types', [ResetController::class, 'getResetTypes'])->name('reset.types');
    Route::get('/reset-status', [ResetController::class, 'update'])->name('reset.status');

    // Inbound menu-mirrored routes (UI entry points)
    Route::prefix('inbound')->group(function () {
   Route::resource('inventory-in', InvInController::class);


        Route::get('labeling', [LabelingController::class, 'index'])->name('inbound.labeling');
        Route::get('labeling/get-item-dates', [LabelingController::class, 'getItemDates'])->name('inbound.labeling.get-item-dates');
        Route::post('labeling/save-batch', [LabelingController::class, 'saveBatch'])->name('inbound.labeling.save-batch');
        Route::get('labeling/getReceiptDetails/{receiptno}', [LabelingController::class, 'getReceiptDetails'])->name('inbound.labeling.getReceiptDetails');
        Route::get('labeling-picklist', [LabelingPicklistController::class, 'index'])->name('inbound.labeling-picklist');
        Route::get('labeling-picklist/print', [LabelingPicklistController::class, 'print'])->name('inbound.labeling-picklist.print');
        Route::get('confirm-labeling', [ConfirmLabelingController::class, 'index'])->name('inbound.confirm-labeling');
        Route::post('confirm-labeling/confirm', [ConfirmLabelingController::class, 'confirmBatch'])->name('inbound.confirm-labeling.confirm');
        Route::get('cancel-labeling', [CancelLabelingController::class, 'index'])->name('inbound.cancel-labeling');
        Route::delete('cancel-labeling', [CancelLabelingController::class, 'destroy'])->name('inbound.cancel-labeling.destroy');
        Route::get('put-away', [PutAwayController::class, 'index'])->name('inbound.put-away');
        Route::post('put-away/auto-putaway', [PutAwayController::class, 'autoPutaway'])->name('inbound.put-away.auto');
        Route::post('put-away/confirm', [PutAwayController::class, 'confirmBatch'])->name('inbound.put-away.confirm');
        Route::delete('put-away/cancel', [PutAwayController::class, 'deleteBatches'])->name('inbound.put-away.cancel.delete');
        Route::get('put-away-confirm', [PutAwayController::class, 'getToConfirmItems'])->name('inbound.put-away-confirm');
        Route::get('putaway-cancel', [PutAwayController::class, 'getToCancelItems'])->name('inbound.put-away-cancel');
        Route::get('put-away-picklist', [PutAwayPicklistController::class, 'index'])->name('inbound.put-away-picklist');
        Route::get('put-away-picklist/details', [PutAwayPicklistController::class, 'itemDetail'])->name('inbound.put-away-picklist.details');
        Route::post('put-away-picklist/store', [PutAwayPicklistController::class, 'store'])->name('inbound.put-away-picklist.store');
        Route::get('put-away-picklist/print/{id}', [PutAwayPicklistController::class, 'print'])->name('inbound.put-away-picklist.print');
        Route::get('purchase-order', [PurchaseOrderController::class, 'index'])->name('inbound.purchase-order');
    });

    // Warehouse API routes for user selection
    Route::prefix('api/warehouse')->group(function () {
        Route::get('user-warehouses', [WarehouseController::class, 'getUserWarehouses']);
        Route::post('select', [WarehouseController::class, 'selectWarehouse']);
        Route::get('current', [WarehouseController::class, 'getCurrentWarehouse']);
        Route::post('check', [WarehouseController::class, 'checkUserWarehouses']);
    });

    // Import Routes
    Route::prefix('upload')->name('upload.')->group(function () {
        // Import Item Master
        Route::get('item-master', [ImportItemMasterController::class, 'itemMaster'])->name('item-master');
        Route::post('item-master', [ImportItemMasterController::class, 'importItem'])->name('item-master.store');
        Route::post('item-master/getColumnConfig', [ImportItemMasterController::class, 'getColumnConfig'])->name('item-master.config');

        // Import Customer
        Route::get('customer', [ImportCustomerController::class, 'index'])->name('customer');
        Route::post('customer', [ImportCustomerController::class, 'importCustomer'])->name('customer.store');
        Route::post('customer/getColumnConfig', [ImportCustomerController::class, 'getColumnConfig'])->name('customer.config');

        // Import Location
        Route::get('location-master', [ImportLocationController::class, 'index'])->name('location');
        Route::post('location-master', [ImportLocationController::class, 'importLocation'])->name('location.store');
        Route::post('location-master/getColumnConfig', [ImportLocationController::class, 'getColumnConfig'])->name('location.config');

        // Import Inventory
        Route::get('inventory', [ImportInvController::class, 'index'])->name('inventory');
        Route::post('inventory', [ImportInvController::class, 'importinv'])->name('inventory.store');
        Route::post('inventory/getColumnConfig', [ImportInvController::class, 'getColumnConfig'])->name('inventory.config');


    });

    // WM domain routes
    Route::prefix('wm')->name('wm.')->group(function () {
        // Customers
        Route::resource('customers', CustomerController::class);

        // Suppliers
        Route::resource('suppliers', SupplierController::class);
        Route::get('suppliers-active', [SupplierController::class, 'getActiveSuppliers'])->name('suppliers.active');



        // Truckers
        Route::resource('truckers', TruckerController::class);

        // Truck Types
        Route::resource('truck-types', TruckTypeController::class);

        // Unit of Measures
        Route::resource('uom', UomController::class);
        Route::get('uom-dropdown', [UomController::class, 'getUom'])->name('uom.dropdown');


        //Location Groups
        Route::resource('location-groups', LocationGroupController::class);

        // Items (Item Master)

        Route::get('items-active', [ItemMasterController::class, 'getItemActive'])->name('items.active');
        Route::get('items-dropdown', [ItemMasterController::class, 'getItems'])->name('items.dropdown');
Route::resource('items', ItemMasterController::class);
        // Locations
        Route::get('locations-dropdown', [LocationController::class, 'getLocations'])->name('locations.dropdown');
        Route::get('locations/is-active/{warehouseId}/{loccode}', [LocationController::class, 'getLocationisActive'])->name('locations.is-active');
        Route::get('locations/location-type/{warehouseId}/{type}', [LocationController::class, 'getLocationTypeisActive'])->name('locations.location-type.is-active');
        Route::resource('locations', LocationController::class);

        // Rooms
        Route::get('rooms-dropdown', [RoomController::class, 'getRooms'])->name('rooms.dropdown');
        Route::get('rooms/by-warehouse/{warehouseId}', [RoomController::class, 'getByWarehouse'])->name('rooms.by-warehouse');
        Route::get('rooms/{id}/locations', [RoomController::class, 'getLocationsByRoom'])->name('rooms.locations');
        Route::resource('rooms', RoomController::class);

    });

    // Purchase Orders
    Route::resource('purchase-orders', PurchaseOrderController::class);

    // Receipt API routes (BEFORE resource to take priority)
    Route::prefix('inbound/receipts')->group(function () {
        // Specific routes first
        Route::get('item-search', [ReceiptController::class, 'searchItemMaster'])->name('wms.receipts.item-search');
        Route::get('po-details/{po_id}', [ReceiptController::class, 'getPODetails'])->name('wms.receipts.po-details');
        Route::post('bulk-items', [ReceiptController::class, 'getBulkItems'])->name('wms.receipts.bulk-items');

        // Generic routes after specific ones
        Route::get('/', [ReceiptController::class, 'apiGetAll'])->name('api.receipts.getAll');
        Route::get('/{id}', [ReceiptController::class, 'apiGetOne'])->name('wms.receipts.getOne');
        Route::put('/{id}/status', [ReceiptController::class, 'updateStatus'])->name('receipts.updateStatus');
    });

    // Receipts resource
    Route::resource('inbound/receipts', ReceiptController::class);

    // Web routes for receipts (keep existing for web interface)
    Route::get('receipts/po-details/{po_id}', [ReceiptController::class, 'getPODetails'])->name('receipts.po-details');

    // Inventory
    Route::resource('inventory', InventoryController::class);
    Route::get('inventory-summary', [InventoryController::class, 'summary'])->name('inventory.summary');
    Route::post('inventory/{id}/cycle-count', [InventoryController::class, 'cycleCount'])->name('inventory.cycle-count');

    // Movements
    Route::resource('movements', MovementController::class);
    Route::get('movements/history/{inventory_id}', [MovementController::class, 'history'])->name('movements.history');
    Route::get('movements/getAvailableLocations/{warehouse_id}', [MovementController::class, 'getAvailableLocations'])->name('movements.getAvailableLocations');
    // for cold storage movement - get rooms by warehouse and then get available locations in that room
    Route::get('movements/getRooms/{warehouseId}', [MovementController::class, 'getRooms'])->name('movements.getRooms');
    Route::get('movements/getAvailableRoomsLocations/{roomId}/{warehouseId}', [MovementController::class, 'getAvailableRoomsLocations'])->name('movements.getAvailableRoomsLocations');
    Route::get('movements-summary', [MovementController::class, 'summary'])->name('movements.summary');


    // Outbound Routes
Route::prefix('outbound')->name('outbound.')->group(function () {

    Route::get('/', [OutboundController::class, 'index'])->name('index');

    // CUSTOM ROUTES FIRST - before resource routes
    Route::get('allocate-inventory/available', [AllocateInventoryController::class, 'getAvailableInventory'])
        ->name('allocate-inventory.available');

    Route::post('allocate-inventory/system-allocation', [AllocateInventoryController::class, 'SystemAllocationRequest'])
        ->name('allocate-inventory.system-allocation');

    Route::get('allocate-inventory/order-details/{issuanceno}', [AllocateInventoryController::class, 'getOrderDetails'])
        ->name('allocate-inventory.order-details');

        Route::resource('inventory-out', InvOutController::class);
    // Issuance Request
    Route::resource('issuance-request', IssuanceRequestController::class);

    // Allocate Inventory - resource route AFTER custom routes
    Route::resource('allocate-inventory', AllocateInventoryController::class);

    // Cancel Issuance Allocation
    Route::delete('cancel-issuance-allocation/batch-destroy', [CancelIssuanceAllocationController::class, 'batchDestroy'])->name('cancel-issuance-allocation.batch-destroy');
    Route::resource('cancel-issuance-allocation', CancelIssuanceAllocationController::class);

    // Issuance Picklist
    Route::get('issuance-picklist/details', [IssuancePicklistController::class, 'itemDetail'])->name('issuance-picklist.details');
    Route::get('issuance-picklist/print/{id}', [IssuancePicklistController::class, 'print'])->name('issuance-picklist.print');
    Route::get('issuance-picklist/store/print/{id}', [IssuancePicklistController::class, 'print'])->name('issuance-picklist.store.print');
    Route::resource('issuance-picklist', IssuancePicklistController::class);

    // Issuance Pick Confirm
    Route::resource('issuance-pick-confirm', IssuancePickConfirmController::class);

    // Issuance Ship-out Confirm
    Route::resource('issuance-ship-out-confirm', IssuanceShipoutConfirmController::class);

    // Issuance Ship-out Cancel
    Route::resource('issuance-ship-out-cancel', IssuanceShipoutCancelController::class);

    // Dispatch Plan
    Route::get('dispatch-plan', [DisptachController::class, 'index'])->name('dispatch-plan');
    Route::get('issuances/available', [DisptachController::class, 'getAvailableIssuances']);
    Route::get('/truckers/list', [DisptachController::class, 'getTruckers']);
    Route::get('/truck-types/list', [DisptachController::class, 'getTruckTypes']);
    Route::post('/dispatch-plan/create-from-issuance', [DisptachController::class, 'createFromIssuance']);
    Route::put('/dispatch-plan/{id}/confirm', [DisptachController::class, 'confirm']);
    Route::get('/dispatch-report/data', [DisptachController::class, 'getReportData']);
    Route::get('/dispatch-header-open', [DisptachController::class, 'getDispatchHeaderOpen'])->name('wms.outbound.dispatch-herader-open');
    Route::get('/dispatch-report', [DisptachController::class, 'getReportData'])->name('wms.outbound.dispatch-report');
 Route::get('/issuances/{id}/details', [DisptachController::class, 'getIssuanceDetails']);
    Route::resource('dispatch-plan', DisptachController::class);
});
    Route::prefix('reports')->name('report.')->group(function () {
        // Batch Info
        Route::get('batch-inventory', ['App\Http\Controllers\WMS\Report\ReportController', 'batchinfo'])->name('report.batchinfo');
        Route::get('good-issued', ['App\Http\Controllers\WMS\Report\ReportController', 'GoodIssued'])->name('report.goodissued');
        Route::get('goods-received', ['App\Http\Controllers\WMS\Report\ReportController', 'GoodReceived'])->name('report.goodreceived');
        Route::get('item-inventory', ['App\Http\Controllers\WMS\Report\ReportController', 'ItemInventory'])->name('report.iteminventory');
        Route::get('movement-pending', ['App\Http\Controllers\WMS\Report\ReportController', 'MovementPending'])->name('report.MovementPending');
        Route::get('movement-history', ['App\Http\Controllers\WMS\Report\ReportController', 'MovementHistory'])->name('report.MovementHistory');
        Route::get('monthly-inventory-ageing', ['App\Http\Controllers\WMS\Report\ReportController', 'monthlyInventoryAgeing'])->name('report.monthly-ageing');

    });

     Route::prefix('storage')->name('storage.')->group(function () {
        // Stock Transfer
        Route::get('stock-transfer', [StockTransferController::class, 'index'])->name('stock-transfer.index');
        Route::get('stock-transfer/search-batches', [StockTransferController::class, 'searchTargetBatches'])->name('stock-transfer.search-batches');
        Route::get('stock-transfer/search-locations', [StockTransferController::class, 'SearchAvailableLocations'])->name('stock-transfer.search-locations');
        Route::get('stock-transfer-picklist', [StockTransferController::class, 'stockTransferPicklist'])->name('stock-transfer.picklist');

        Route::get('stock-transfer-picklist/details', [StockTransferController::class, 'itemDetail'])->name('stock-transfer.picklist.details');
        Route::post('stock-transfer-picklist/store', [StockTransferController::class, 'stockTransferPickliststore'])->name('stock-transfer.picklist.store');
        Route::get('stock-transfer-picklist/print/{id}', [StockTransferController::class, 'print'])->name('stock-transfer.picklist.print');

        Route::get('stock-transfer-confirm', [StockTransferController::class, 'getToConfirmItems'])->name('stock-transfer.confirm');
        Route::get('stock-transfer-cancel', [StockTransferController::class, 'getToCancelItems'])->name('stock-transfer.cancel');
        Route::delete('stock-transfer-cancel', [StockTransferController::class, 'deleteStockTransfer'])->name('stock-transfer.cancel.delete');
        Route::post('stock-transfer/location', [StockTransferController::class, 'saveBatchtoLocation'])->name('stock-transfer.location');
        Route::post('stock-transfer/batchtobatch', [StockTransferController::class, 'saveBatchtoBatch'])->name('stock-transfer.batchtobatch');
        Route::post('stock-transfer-confirm', [StockTransferController::class, 'confirmBatch'])->name('stock-transfer.confirm-batch');

        Route::get('case-pick-replenishment', [ReplenishController::class, 'caseReplenishment'])->name('case-pick-replenishment');
        Route::get('piece-pick-replenishment', [ReplenishController::class, 'pieseReplenishment'])->name('piece-pick-replenishment');
     });

    Route::prefix('maintenance')->name('maintenance.')->group(function () {
        // Batch Lock
        Route::get('batch-lock', [InvMaintenanceController::class, 'batchlock'])->name('maintenance.batchlock');
        Route::post('batch-lock/toggle/{id}', [InvMaintenanceController::class, 'toggleBatchLock'])->name('batchlock.toggle');
        // Batch Lot Update
        Route::get('batch-lot-update', [InvMaintenanceController::class, 'batchlotupdate'])->name('batchlotupdate');
        Route::post('batch-lot-update/update', [InvMaintenanceController::class, 'updateBatches'])->name('batchlotupdate.update');
        // Close PO
        Route::get('close-po', [InvMaintenanceController::class, 'closepo'])->name('maintenance.closepo');
        // Cancel PO
        Route::get('cancel-po', [InvMaintenanceController::class, 'cancelpo'])->name('maintenance.cancelpo');
        // Cancel Receipt
        Route::get('cancel-receipts', [InvMaintenanceController::class, 'cancelreceipt'])->name('maintenance.cancelreceipt');
        // Close Receipt
        Route::get('close-receipts', [InvMaintenanceController::class, 'closereceipt'])->name('maintenance.closereceipt');
        // Close Order
        Route::get('close-order-requests', [InvMaintenanceController::class, 'closeorder'])->name('maintenance.closeorder');
        // Cancel Order
        Route::get('cancel-order-requests', [InvMaintenanceController::class, 'cancelorder'])->name('maintenance.cancelorder');
    });
});
