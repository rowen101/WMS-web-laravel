<?php

use App\Http\Controllers\Api\ApiAuthController;
use App\Http\Controllers\Api\ApiDashboardController;
use App\Http\Controllers\Api\ApiReceiptController;
use App\Http\Controllers\Api\ApiSupplierController;
use App\Http\Controllers\Api\BatchMController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\ItemMasterController;
use App\Http\Controllers\Api\MovementController;
use App\Http\Controllers\Api\PutawayController;
use App\Http\Controllers\Api\ReplenishController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('mAuth')->group(function () {
    Route::post('verify-user', [ApiAuthController::class, 'verifyUser']);
    Route::post('login', [ApiAuthController::class, 'login']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        $user = $request->user();
        return response()->json([
            'id' => $user->id,
            'uuid' => $user->uuid ?? null,
            'userName' => $user->name,
            'email' => $user->email,
            'warehouseId' => $user->warehouse_id ?? null,
        ]);
    });

    Route::get('/dashboard/stats', [ApiDashboardController::class, 'getStats']);
    Route::get('/user/warehouses', [ApiDashboardController::class, 'getUserWarehouses']);

    // Receipt routes
    Route::get('/mReceived', [ApiReceiptController::class, 'index']);
    Route::post('/mReceived', [ApiReceiptController::class, 'store']);
    Route::get('/mReceived/{id}', [ApiReceiptController::class, 'show']);
    Route::put('/mReceived/{id}', [ApiReceiptController::class, 'update']);
    Route::put('/mReceived/confirm/{id}', [ApiReceiptController::class, 'confirm']);
    Route::put('/mReceived/delete/{id}', [ApiReceiptController::class, 'destroy']);

    // Supplier routes
    Route::get('/suppliers', [ApiSupplierController::class, 'index']);

    // Item Master routes
    Route::get('/items', [ItemMasterController::class, 'index']);
    Route::get('/items/case-replenishment', [ItemMasterController::class, 'getItemCaseReplenishment']);

    // Batch Management routes
    Route::get('/batch/receipts', [BatchMController::class, 'index']);
    Route::post('/batch/store', [BatchMController::class, 'store']);
    Route::get('/batch/search-item', [BatchMController::class, 'searchItem']);
    Route::post('/batch/get-item-dates', [BatchMController::class, 'getItemDates']);
    Route::get('/batch/get-batch-info', [BatchMController::class, 'batcinfo']);
    // Movement routes
    Route::get('/movement/putaway', [MovementController::class, 'getPutawayItems']);
    Route::get('/movement/stock-transfer', [MovementController::class, 'getStockTransferItems']);
    Route::get('/movement/stock-transfer-location', [MovementController::class, 'getStockTransferByLocationItems']);
    Route::get('/movement/stock-issuance', [MovementController::class, 'getStockIssuanceItems']);
    Route::post('/movement/store', [MovementController::class, 'store']);

    Route::get('/movement/stock-transfer/pending', [MovementController::class, 'getStockTransferToConfirm']);
    Route::post('/movement/stock-transfer/confirm', [MovementController::class, 'confirmStockTransfer']);
    Route::post('/movement/add-replenishment', [MovementController::class, 'addReplenishment']);
    // Putaway confirmation
    Route::get('/putaway/to-confirm-items', [PutawayController::class, 'getToConfirmItems']);
    Route::post('/putaway/confirm-batch', [PutawayController::class, 'confirmBatch']);
    Route::get('/location/location-id', [MovementController::class, 'getLocation']);
    Route::get('/movement/search-batches', [MovementController::class, 'searchTargetBatches']);

    // Inventory routes
    Route::get('/inventory/cyclecountsearch', [InventoryController::class, 'cycleCountSearch']);
    Route::post('/inventory/cyclecountupdate', [InventoryController::class, 'cycleCountUpdate']);
    Route::get('/inventory/ItemInventory', [InventoryController::class, 'ItemInventory']);

    Route::get('/replenishment/case', [ReplenishController::class, 'caseReplenishment']);
});
