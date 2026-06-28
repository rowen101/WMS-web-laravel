<?php

namespace App\Http\Controllers\WMS;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Models\Wms\WmLocation;
use App\Models\Wms\WmMovement;
use App\Models\Wms\WmPoheader;
use App\Models\Wms\WmWarehouse;
use App\Models\Wms\WmItemmaster;
use App\Models\Wms\WmInventory;
use App\Models\Wms\WmMovementHistory;
use App\Models\Wms\WmReceiptheader;
use App\Models\Wms\WmIssuanceHeader;
use Illuminate\Http\JsonResponse;
use App\Models\Wms\WmWarehouseKpi;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use App\Services\Wms\StockAgingAnalysisService;

class DashboardController extends Controller
{
    private StockAgingAnalysisService $stockAgingAnalysisService;

    public function __construct(StockAgingAnalysisService $stockAgingAnalysisService)
    {
        $this->stockAgingAnalysisService = $stockAgingAnalysisService;
    }

    /**
     * Display the WMS dashboard.
     */
    public function index(Request $request)
    {
        $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            // For Inertia, we'll get the first active warehouse if not specified
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }

        $dashboardData = $this->getDashboardData($warehouseId);
        $dashboardTestData = $this->getDashboardTestData($warehouseId);

        // Get warehouses for filter
        $warehouses = WmWarehouse::where('isactive', true)
            ->select('id', 'code', 'description')
            ->get();

        return Inertia::render('WMS/dashboard/index', [
            'dashboardData' => $dashboardData,
            'stats' => $dashboardTestData['stats'],
            'recentMovements' => $dashboardTestData['recentMovements'],
            'topMovingItems' => $dashboardTestData['topMovingItems'],
            'recentReceiving' => $dashboardTestData['recentReceiving'],
            'inventoryByStatus' => $dashboardTestData['inventoryByStatus'],
            'warehouses' => $warehouses,
            'selectedWarehouse' => $warehouseId
        ]);
    }

    /**
     * Get dashboard data as JSON (API endpoint).
     */
    public function getDashboard(Request $request): JsonResponse
    {
       $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            // For Inertia, we'll get the first active warehouse if not specified
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }
        $dashboardData = $this->getDashboardData($warehouseId);

        return response()->json($dashboardData);
    }

   public function getStockAgingAnalysis(Request $request): JsonResponse
{
    $warehouseId = $request->user()->warehouse_id;

    if (!$warehouseId) {
        $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
        $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
    }

    $year = (int) $request->get('year', Carbon::now()->year);

    // Dynamic validation - get min and max years from the database
    $yearRange = DB::table('view_wm_inventoryrecord')
        ->select(
            DB::raw('MIN(expiryyear) as min_year'),
            DB::raw('MAX(expiryyear) as max_year')
        )
        ->first();

    // Validate year against database range or use current year if no data exists
    if ($yearRange && $yearRange->min_year && $yearRange->max_year) {
        if ($year < $yearRange->min_year || $year > $yearRange->max_year) {
            $year = (int) Carbon::now()->year;
        }
    } else {
        // If no data in view, just ensure year is reasonable (e.g., within 10 years of current)
        $currentYear = Carbon::now()->year;
        if ($year < $currentYear - 10 || $year > $currentYear + 10) {
            $year = $currentYear;
        }
    }

    return response()->json(
        $this->stockAgingAnalysisService->build($warehouseId, $year)
    );
}

    /**
     * Get inventory summary by location type.
     */
    public function getInventorySummary(Request $request): JsonResponse
    {
        $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            // For Inertia, we'll get the first active warehouse if not specified
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }

        $query = DB::table('wm_inventory as inv')
            ->join('wm_location as loc', 'inv.location_id', '=', 'loc.id')
            ->join('wm_itemmaster as item', 'inv.itemmaster_id', '=', 'item.id')
            ->select(
                'loc.locationtype',
                DB::raw('SUM(inv.quantity) as total_qty'),
                DB::raw('COUNT(DISTINCT inv.itemmaster_id) as unique_items'),
                DB::raw('COUNT(inv.id) as total_records')
            )
            ->groupBy('loc.locationtype');

        if ($warehouseId) {
            $query->where('loc.warehouse_id', $warehouseId);
        }

        $inventorySummary = $query->get();

        return response()->json($inventorySummary);
    }

    /**
     * Get recent movements.
     */
    public function getRecentMovements(Request $request): JsonResponse
    {
       $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            // For Inertia, we'll get the first active warehouse if not specified
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }
        $limit = $request->get('limit', 10);

        $query = WmMovement::with(['warehouse', 'inventory.itemMaster', 'locationTo'])
            ->orderBy('createdate', 'desc')
            ->limit($limit);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $recentMovements = $query->get();

        return response()->json($recentMovements);
    }

    /**
     * Get pending purchase orders.
     */
    public function getPendingPOs(Request $request): JsonResponse
    {
        $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            // For Inertia, we'll get the first active warehouse if not specified
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }

        $query = WmPoheader::with(['supplier', 'warehouse'])
            ->where('status', 'PENDING')
            ->orderBy('podate', 'desc')
            ->limit($limit);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $pendingPOs = $query->get();

        return response()->json($pendingPOs);
    }

    /**
     * Get low stock items.
     */
    public function getLowStockItems(Request $request): JsonResponse
    {
        $warehouseId = $request->get('warehouse_id') ?? $request->user()->warehouse_id;

        if (!$warehouseId) {
            // For Inertia, we'll get the first active warehouse if not specified
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }

        $query = DB::table('wm_itemmaster as item')
            ->leftJoin('wm_inventory as inv', 'item.id', '=', 'inv.itemmaster_id')
            ->select(
                'item.id',
                'item.itemcode',
                'item.description',
                'item.safestocklevel',
                DB::raw('COALESCE(SUM(inv.quantity), 0) as current_stock')
            )
            ->where('item.isactive', 1)
            ->groupBy('item.id', 'item.itemcode', 'item.description', 'item.safestocklevel')
            ->havingRaw('COALESCE(SUM(inv.quantity), 0) < item.safestocklevel')
            ->orderBy('current_stock', 'asc');

        // Filter by warehouse
        if ($warehouseId) {
            $query->leftJoin('wm_location as loc', 'inv.location_id', '=', 'loc.id')
                ->where('loc.warehouse_id', $warehouseId)
                ->orWhereNull('inv.id');
        }

        $lowStockItems = $query->get();

        return response()->json($lowStockItems);
    }
    /**
     * Get warehouse statistics.
     */
    public function getWarehouseStats(Request $request): JsonResponse
    {
       $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            // For Inertia, we'll get the first active warehouse if not specified
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }

        $stats = [];

        // Total warehouses
        $stats['total_warehouses'] = WmWarehouse::where('isactive', true)->count();

        // Items count
        $itemsQuery = WmItemmaster::where('status', 'A');
        if ($warehouseId) {
            $itemsQuery->where('warehouse_id', $warehouseId);
        }
        $stats['total_items'] = $itemsQuery->count();

        // Locations count
        $locationsQuery = WmLocation::where('isactive', true);
        if ($warehouseId) {
            $locationsQuery->where('warehouse_id', $warehouseId);
        }
        $stats['total_locations'] = $locationsQuery->count();

        // Purchase orders count
        $poQuery = WmPoheader::query();
        if ($warehouseId) {
            $poQuery->where('warehouse_id', $warehouseId);
        }
        $stats['total_pos'] = $poQuery->count();
        $stats['pending_pos'] = $poQuery->where('status', 'PENDING')->count();

        // Movements count (today)
        $movementsQuery = WmMovement::whereDate('createdate', today());
        if ($warehouseId) {
            $movementsQuery->where('warehouse_id', $warehouseId);
        }
        $stats['todays_movements'] = $movementsQuery->count();

        return response()->json($stats);
    }

    /**
     * Get warehouse KPI data.
     */
    public function getWarehouseKpis(Request $request): JsonResponse
    {
      $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            // For Inertia, we'll get the first active warehouse if not specified
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }
        $period = $request->get('period', 'daily');
        $limit = $request->get('limit', 30);

        if (!$warehouseId) {
            return response()->json(['error' => 'Warehouse ID is required'], 400);
        }

        $kpis = WmWarehouseKpi::getDashboardKpis($warehouseId, $period, $limit);

        return response()->json($kpis);
    }

    /**
     * Get latest KPI for a warehouse.
     */
    public function getLatestKpi(Request $request): JsonResponse
    {
      $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            // For Inertia, we'll get the first active warehouse if not specified
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }
        $period = $request->get('period', 'daily');

        if (!$warehouseId) {
            return response()->json(['error' => 'Warehouse ID is required'], 400);
        }

        $latestKpi = WmWarehouseKpi::getLatestKpi($warehouseId, $period);

        return response()->json($latestKpi);
    }

    /**
     * Get KPI trends for charts.
     */
    public function getKpiTrends(Request $request): JsonResponse
    {
       $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            // For Inertia, we'll get the first active warehouse if not specified
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }
        $period = $request->get('period', 'daily');
        $days = $request->get('days', 30);

        if (!$warehouseId) {
            return response()->json(['error' => 'Warehouse ID is required'], 400);
        }

        $startDate = now()->subDays($days)->format('Y-m-d');
        $endDate = now()->format('Y-m-d');

        $trends = WmWarehouseKpi::forWarehouse($warehouseId)
            ->period($period)
            ->dateRange($startDate, $endDate)
            ->orderBy('kpi_date', 'asc')
            ->select([
                'kpi_date',
                'total_inventory_value',
                'inventory_turnover_ratio',
                'order_fulfillment_rate',
                'space_utilization_percentage',
                'inventory_accuracy_percentage',
                'total_receipts',
                'total_issues',
                'damaged_items_count',
                'customer_satisfaction_score'
            ])
            ->get();

        return response()->json($trends);
    }

    /**
     * Get KPI summary for dashboard cards.
     */
    public function getKpiSummary(Request $request): JsonResponse
    {
       $warehouseId = $request->user()->warehouse_id;

        if (!$warehouseId) {
            // For Inertia, we'll get the first active warehouse if not specified
            $firstWarehouse = WmWarehouse::where('isactive', 1)->first();
            $warehouseId = $firstWarehouse ? $firstWarehouse->id : null;
        }
        $period = $request->get('period', 'daily');

        if (!$warehouseId) {
            return response()->json(['error' => 'Warehouse ID is required'], 400);
        }

        $latestKpi = WmWarehouseKpi::getLatestKpi($warehouseId, $period);

        if (!$latestKpi) {
            return response()->json([
                'inventory_value' => 0,
                'fulfillment_rate' => 0,
                'space_utilization' => 0,
                'accuracy_percentage' => 0,
                'total_movements' => 0,
                'damage_rate' => 0
            ]);
        }

        $summary = [
            'inventory_value' => $latestKpi->total_inventory_value,
            'fulfillment_rate' => $latestKpi->order_fulfillment_rate,
            'space_utilization' => $latestKpi->space_utilization_percentage,
            'accuracy_percentage' => $latestKpi->inventory_accuracy_percentage,
            'total_movements' => $latestKpi->total_receipts + $latestKpi->total_issues + $latestKpi->total_transfers,
            'damage_rate' => $latestKpi->damage_rate_percentage,
            'customer_satisfaction' => $latestKpi->customer_satisfaction_score,
            'kpi_date' => $latestKpi->kpi_date
        ];

        return response()->json($summary);
    }

    /**
     * Private method to get comprehensive dashboard data.
     */
    private function getDashboardData($warehouseId = null)
    {
        $data = [];

        // Warehouse statistics
        $data['stats'] = $this->getWarehouseStatsData($warehouseId);

        // Inventory summary by location type
        $data['inventory_summary'] = $this->getInventorySummaryData($warehouseId);

        // Recent movements (last 5)
        $data['recent_movements'] = $this->getRecentMovementsData($warehouseId, 5);

        // Pending purchase orders (last 5)
        $data['pending_pos'] = $this->getPendingPOsData($warehouseId, 5);

        // Low stock items (top 5)
        $data['low_stock_items'] = $this->getLowStockItemsData($warehouseId, 5);

        // Inventory Pivot (New)
        $data['inventory_pivot'] = $this->getInventoryPivotData($warehouseId);

        // Daily Movement Pivot (New)
        $data['daily_movement_pivot'] = $this->getDailyMovementPivotData($warehouseId);

        // Expiry Stats (New)
        $data['expiry_stats'] = $this->getExpiryStatsData($warehouseId);

        // Pending Transactions (New)
        $data['pending_transactions'] = $this->getPendingTransactionsData($warehouseId);

        // KPI data if warehouse is selected
        if ($warehouseId) {
            $data['latest_kpi'] = WmWarehouseKpi::getLatestKpi($warehouseId, 'daily');
            $data['kpi_trends'] = WmWarehouseKpi::getDashboardKpis($warehouseId, 'daily', 7);
        }

        return $data;
    }

    private function getWarehouseStatsData($warehouseId = null)
    {
        $query = WmWarehouse::where('isactive', true);

        if ($warehouseId) {
            $query->where('id', $warehouseId);
        }

        return [
            'totalWarehouses' => $query->count(),
            'activeWarehouses' => $query->count()
        ];
    }

    private function getInventorySummaryData($warehouseId = null)
    {
        $query = DB::table('wm_inventory as inv')
            ->join('wm_location as loc', 'inv.location_id', '=', 'loc.id')
            ->select(
                'loc.locationtype',
                DB::raw('SUM(inv.quantity) as total_qty'),
                DB::raw('COUNT(DISTINCT inv.itemmaster_id) as unique_items')
            )
            ->groupBy('loc.locationtype');

        if ($warehouseId) {
            $query->where('loc.warehouse_id', $warehouseId);
        }

        return $query->get();
    }

    private function getRecentMovementsData($warehouseId = null, $limit = 5)
    {
        $query = WmMovement::with(['warehouse', 'inventory.itemMaster'])
            ->orderBy('createdate', 'desc')
            ->limit($limit);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return $query->get();
    }

    private function getPendingPOsData($warehouseId = null, $limit = 5)
    {
        $query = WmPoheader::with(['supplier', 'warehouse'])
            ->where('status', 'PENDING')
            ->orderBy('podate', 'desc')
            ->limit($limit);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return $query->get();
    }

    private function getLowStockItemsData($warehouseId = null, $limit = 5)
    {
        $query = DB::table('wm_itemmaster as item')
            ->leftJoin('wm_inventory as inv', 'item.id', '=', 'inv.itemmaster_id')
            ->select(
                'item.id',
                'item.itemcode',
                'item.description',
                'item.safestocklevel',
                DB::raw('COALESCE(SUM(inv.quantity), 0) as current_stock')
            )
            ->where('item.status', 'A')
            ->groupBy('item.id', 'item.itemcode', 'item.description', 'item.safestocklevel')
            ->havingRaw('COALESCE(SUM(inv.quantity), 0) < item.safestocklevel')
            ->orderBy('current_stock', 'asc');

        if ($warehouseId) {
            $query->where('item.warehouse_id', $warehouseId);
        }

        return $query->limit($limit)->get();
    }

    private function getInventoryPivotData($warehouseId = null)
    {
        $query = DB::table('wm_inventory as inv')
            ->join('wm_location as loc', 'inv.location_id', '=', 'loc.id')
            ->select(
                'loc.locationtype',
                DB::raw('SUM(inv.quantity) as total_qty')
            )
            ->groupBy('loc.locationtype');

        if ($warehouseId) {
            $query->where('loc.warehouse_id', $warehouseId);
        }

        $records = $query->get();

        $pivotData = [
            "RECEIVING" => 0,
            "SHIPPING" => 0,
            "DISCREPANCY" => 0,
            "BULKSTORAGE" => 0,
            "BULKPICK" => 0,
            "CASEPICK" => 0,
            "PIECEPICK" => 0,
            "RESTRICTED" => 0,
            "DAMAGED" => 0
        ];

        foreach ($records as $record) {
            if (array_key_exists($record->locationtype, $pivotData)) {
                $pivotData[$record->locationtype] = (int)$record->total_qty;
            }
        }

        return $pivotData;
    }

    private function getDailyMovementPivotData($warehouseId = null)
    {
        $today = Carbon::today()->toDateString();

        $historyCounts = DB::table('wm_movementhistory')
            ->select('movementcode', DB::raw('count(*) as count'))
            ->where('status', 'C')
            ->whereDate('created_at', $today);

        if ($warehouseId) {
            $historyCounts->where('warehouse_id', $warehouseId);
        }

        $historyCounts = $historyCounts->groupBy('movementcode')
            ->pluck('count', 'movementcode')
            ->toArray();

        $pendingCounts = DB::table('wm_movement')
            ->select('movementcode', DB::raw('count(*) as count'));

        if ($warehouseId) {
            $pendingCounts->where('warehouse_id', $warehouseId);
        }

        $pendingCounts = $pendingCounts->groupBy('movementcode')
            ->pluck('count', 'movementcode')
            ->toArray();

        $pivotData = [
            "PA" => 0,
            "ST" => 0,
            "SR" => 0,
            "SI" => 0,
            "RR" => 0,
            "SC" => 0
        ];

        foreach ($historyCounts as $code => $count) {
            if (array_key_exists($code, $pivotData)) {
                $pivotData[$code] += $count;
            }
        }

        foreach ($pendingCounts as $code => $count) {
             if (array_key_exists($code, $pivotData)) {
                $pivotData[$code] += $count;
            }
        }

        return $pivotData;
    }

    private function getExpiryStatsData($warehouseId = null)
    {
        $now = Carbon::now();
        $thirtyDaysLater = Carbon::now()->addDays(30);

        // Base query for reuse
        $query = DB::table('wm_inventory');
        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        // Near Expiry
        $nearExpiry = (clone $query)
            ->where('expirydate', '>=', $now)
            ->where('expirydate', '<=', $thirtyDaysLater)
            ->sum('quantity');

        // Expired
        $expired = (clone $query)
            ->where('expirydate', '<', $now)
            ->sum('quantity');

        return [
            'nearExpiry' => (float)($nearExpiry ?? 0),
            'expired' => (float)($expired ?? 0)
        ];
    }

    private function getPendingTransactionsData($warehouseId = null)
    {
        $data = [
            'open_receipts' => 0,
            'for_batch_labeling' => 0,
            'for_put_away' => 0,
            'open_issuance' => 0
        ];

        // Open Receipts: count wm_receiptheader status 0
        $receiptQuery = WmReceiptheader::where('status', 'O');
        if ($warehouseId) {
            $receiptQuery->where('warehouse_id', $warehouseId);
        }
        $data['open_receipts'] = $receiptQuery->count();

        // For Put-away: wm_inventory in RECEIVING location
        // We need to join with wm_location to check locationtype
        $putAwayQuery = WmInventory::join('wm_location', 'wm_inventory.location_id', '=', 'wm_location.id')
            ->where('wm_location.locationtype', 'RECEIVING');

        if ($warehouseId) {
            $putAwayQuery->where('wm_location.warehouse_id', $warehouseId);
        }
        $data['for_put_away'] = $putAwayQuery->count();

        // Open Issuance: count wm_issuanceheader status O, P
        $issuanceQuery = WmIssuanceHeader::whereIn('status', ['O', 'P']);
        if ($warehouseId) {
            $issuanceQuery->where('warehouse_id', $warehouseId);
        }
        $data['open_issuance'] = $issuanceQuery->count();

        // For Batch Labeling: count wm_movement where movementcode RR
        $batchLabelQuery = WmMovement::where('movementcode', 'RR');
        if ($warehouseId) {
            $batchLabelQuery->where('warehouse_id', $warehouseId);
        }
        $data['for_batch_labeling'] = $batchLabelQuery->count();

        return $data;
    }

    private function getDashboardTestData($warehouseId = null): array
    {
        $inventoryGoodQuery = WmInventory::query()->where('wm_inventory.status', 'G');
        if ($warehouseId) {
            $inventoryGoodQuery->where('wm_inventory.warehouse_id', $warehouseId);
        }
        $totalPallets = (float) ($inventoryGoodQuery->sum('wm_inventory.quantity') ?? 0);

        $totalWeight = 0;
        try {
            $weightQuery = WmInventory::query()
                ->where('wm_inventory.status', 'G')
                ->leftJoin('wm_itemmaster as item', 'wm_inventory.itemmaster_id', '=', 'item.id')
                ->select(DB::raw('SUM(wm_inventory.quantity * COALESCE(item.unitweight, 0)) as total_weight'));

            if ($warehouseId) {
                $weightQuery->where('wm_inventory.warehouse_id', $warehouseId);
            }

            $totalWeight = (float) ($weightQuery->value('total_weight') ?? 0);
        } catch (\Exception $e) {
            $totalWeight = 0;
        }

        $damagedQty = 0;
        try {
            $damagedQuery = WmInventory::query()->where('wm_inventory.status', 'D');
            if ($warehouseId) {
                $damagedQuery->where('wm_inventory.warehouse_id', $warehouseId);
            }
            $damagedQty = (float) ($damagedQuery->sum('wm_inventory.quantity') ?? 0);
        } catch (\Exception $e) {
            $damagedQty = 0;
        }

        $pendingRR = 0;
        try {
            $receiptQuery = WmReceiptheader::where('status', 'O');
            if ($warehouseId) {
                $receiptQuery->where('warehouse_id', $warehouseId);
            }
            $pendingRR = $receiptQuery->count() ?? 0;
        } catch (\Exception $e) {
            $pendingRR = 0;
        }

        $pendingOrders = 0;
        try {
            $poQuery = WmPoheader::where('status', 'PENDING');
            if ($warehouseId) {
                $poQuery->where('warehouse_id', $warehouseId);
            }
            $pendingOrders = $poQuery->count() ?? 0;
        } catch (\Exception $e) {
            $pendingOrders = 0;
        }

        $pendingIssuance = 0;
        try {
            $issuanceQuery = WmIssuanceHeader::whereIn('status', ['O', 'P']);
            if ($warehouseId) {
                $issuanceQuery->where('warehouse_id', $warehouseId);
            }
            $pendingIssuance = $issuanceQuery->count() ?? 0;
        } catch (\Exception $e) {
            $pendingIssuance = 0;
        }

        $expiringSoon = 0;
        try {
            $expQuery = WmInventory::query()
                ->where('wm_inventory.status', 'G')
                ->where('expirydate', '<=', Carbon::now()->addDays(30))
                ->where('expirydate', '>=', Carbon::now());

            if ($warehouseId) {
                $expQuery->where('wm_inventory.warehouse_id', $warehouseId);
            }

            $expiringSoon = $expQuery->count() ?? 0;
        } catch (\Exception $e) {
            $expiringSoon = 0;
        }

        $lowStockItems = 0;
        try {
            $lowStockQuery = DB::table('wm_itemmaster as item')
                ->leftJoin('wm_inventory as inv', function ($join) {
                    $join->on('item.id', '=', 'inv.itemmaster_id')
                        ->where('inv.status', '=', 'G');
                })
                ->select(
                    'item.id',
                    DB::raw('COALESCE(SUM(inv.quantity), 0) as current_stock'),
                    DB::raw('COALESCE(item.safestocklevel, 0) as safestocklevel')
                )
                ->groupBy('item.id', 'item.safestocklevel')
                ->havingRaw('COALESCE(SUM(inv.quantity), 0) < COALESCE(item.safestocklevel, 0)');

            if ($warehouseId) {
                $lowStockQuery->where('item.warehouse_id', $warehouseId);
            }

            $lowStockItems = $lowStockQuery->count() ?? 0;
        } catch (\Exception $e) {
            $lowStockItems = 0;
        }

        $recentMovements = collect();
        try {
            $recentMovements = DB::table('wm_movementhistory as mh')
                ->leftJoin('wm_itemmaster as item', 'mh.itemmaster_id', '=', 'item.id')
                ->select(
                    'mh.id',
                    'mh.movementcreatedate',
                    'mh.movementcode',
                    'mh.movement_id',
                    'mh.moveqty',
                    'mh.moveuom',
                    'mh.remarks',
                    'item.itemcode'
                )
                ->when($warehouseId, fn ($q) => $q->where('mh.warehouse_id', $warehouseId))
                ->orderBy('mh.movementcreatedate', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($row) {
                    $type = match ($row->movementcode) {
                        'RR' => 'receiving',
                        'SI' => 'issuance',
                        'ST' => 'transfer',
                        default => 'adjustment',
                    };

                    return [
                        'id' => $row->id,
                        'created_at' => $row->movementcreatedate,
                        'movement_type' => $type,
                        'reference_number' => $row->movement_id,
                        'itemcode' => $row->itemcode,
                        'quantity_change' => (float) ($row->moveqty ?? 0),
                        'uom' => $row->moveuom,
                        'remarks' => $row->remarks,
                    ];
                });
        } catch (\Exception $e) {
            $recentMovements = collect();
        }

        $topMovingItems = collect();
        try {
            $topMovingItems = DB::table('wm_movementhistory as mh')
                ->join('wm_itemmaster as item', 'mh.itemmaster_id', '=', 'item.id')
                ->select(
                    'item.itemcode',
                    'item.description',
                    DB::raw('COALESCE(SUM(mh.moveqty), 0) as total_moved')
                )
                ->where('mh.movementcode', 'SI')
                ->where('mh.movementcreatedate', '>=', Carbon::now()->subDays(30))
                ->when($warehouseId, fn ($q) => $q->where('mh.warehouse_id', $warehouseId))
                ->groupBy('item.id', 'item.itemcode', 'item.description')
                ->orderByRaw('ABS(COALESCE(SUM(mh.moveqty), 0)) desc')
                ->limit(5)
                ->get();
        } catch (\Exception $e) {
            $topMovingItems = collect();
        }

        $recentReceiving = collect();
        try {
            $recentReceivingQuery = WmReceiptheader::query()
                ->select('id', 'receiptno', 'supname', 'updated_at')
                ->where('status', 'C')
                ->orderBy('updated_at', 'desc')
                ->limit(5);

            if ($warehouseId) {
                $recentReceivingQuery->where('warehouse_id', $warehouseId);
            }

            $recentReceiving = $recentReceivingQuery->get()->map(function ($row) {
                return [
                    'id' => $row->id,
                    'rr_number' => $row->receiptno,
                    'supplier' => $row->supname,
                    'completed_at' => $row->updated_at,
                ];
            });
        } catch (\Exception $e) {
            $recentReceiving = collect();
        }

        $inventoryByStatus = collect();
        try {
            $invStatusQuery = WmInventory::query()
                ->select(
                    'wm_inventory.status',
                    DB::raw('COUNT(*) as count'),
                    DB::raw('SUM(wm_inventory.quantity) as total_quantity')
                )
                ->groupBy('wm_inventory.status');

            if ($warehouseId) {
                $invStatusQuery->where('wm_inventory.warehouse_id', $warehouseId);
            }

            $inventoryByStatus = $invStatusQuery->get();
        } catch (\Exception $e) {
            $inventoryByStatus = collect();
        }

        $stats = [
            'total_pallets' => $totalPallets,
            'total_weight' => $totalWeight,
            'pending_rr' => $pendingRR,
            'pending_orders' => $pendingOrders,
            'pending_issuance' => $pendingIssuance,
            'expiring_soon' => $expiringSoon,
            'low_stock_items' => $lowStockItems,
            'damaged_items' => $damagedQty,
            'good_pallets' => $totalPallets,
        ];

        return [
            'stats' => $stats,
            'recentMovements' => $recentMovements,
            'topMovingItems' => $topMovingItems,
            'recentReceiving' => $recentReceiving,
            'inventoryByStatus' => $inventoryByStatus,
        ];
    }
}
