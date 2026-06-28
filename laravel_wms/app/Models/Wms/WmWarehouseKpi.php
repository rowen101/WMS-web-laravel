<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WmWarehouseKpi extends Model
{
    protected $table = 'wm_warehouse_kpi';

    protected $fillable = [
        'warehouse_id',
        'kpi_date',
        'kpi_period',
        'total_inventory_value',
        'total_items_count',
        'inventory_turnover_ratio',
        'stockout_incidents',
        'inventory_accuracy_percentage',
        'total_receipts',
        'total_issues',
        'total_adjustments',
        'total_transfers',
        'receipt_accuracy_percentage',
        'issue_accuracy_percentage',
        'order_fulfillment_rate',
        'average_pick_time_minutes',
        'average_put_away_time_minutes',
        'damaged_items_count',
        'damage_rate_percentage',
        'space_utilization_percentage',
        'active_locations_count',
        'total_locations_count',
        'labor_productivity_score',
        'storage_cost_per_unit',
        'handling_cost_per_transaction',
        'total_operational_cost',
        'cycle_count_accuracy',
        'discrepancy_count',
        'customer_satisfaction_score',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'kpi_date' => 'date',
        'total_inventory_value' => 'decimal:2',
        'inventory_turnover_ratio' => 'decimal:4',
        'inventory_accuracy_percentage' => 'decimal:2',
        'receipt_accuracy_percentage' => 'decimal:2',
        'issue_accuracy_percentage' => 'decimal:2',
        'order_fulfillment_rate' => 'decimal:2',
        'average_pick_time_minutes' => 'decimal:2',
        'average_put_away_time_minutes' => 'decimal:2',
        'damage_rate_percentage' => 'decimal:2',
        'space_utilization_percentage' => 'decimal:2',
        'labor_productivity_score' => 'decimal:2',
        'storage_cost_per_unit' => 'decimal:4',
        'handling_cost_per_transaction' => 'decimal:4',
        'total_operational_cost' => 'decimal:2',
        'cycle_count_accuracy' => 'decimal:2',
        'customer_satisfaction_score' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Get the warehouse that owns the KPI record.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(WmWarehouse::class, 'warehouse_id');
    }

    /**
     * Scope to filter by warehouse
     */
    public function scopeForWarehouse($query, $warehouseId)
    {
        return $query->where('warehouse_id', $warehouseId);
    }

    /**
     * Scope to filter by date range
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('kpi_date', [$startDate, $endDate]);
    }

    /**
     * Scope to filter by period
     */
    public function scopePeriod($query, $period)
    {
        return $query->where('kpi_period', $period);
    }

    /**
     * Get KPI data for dashboard
     */
    public static function getDashboardKpis($warehouseId, $period = 'daily', $limit = 30)
    {
        return self::forWarehouse($warehouseId)
            ->period($period)
            ->orderBy('kpi_date', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get latest KPI for a warehouse
     */
    public static function getLatestKpi($warehouseId, $period = 'daily')
    {
        return self::forWarehouse($warehouseId)
            ->period($period)
            ->orderBy('kpi_date', 'desc')
            ->first();
    }
}
