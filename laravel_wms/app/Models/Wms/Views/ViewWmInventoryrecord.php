<?php

namespace App\Models\Wms\Views;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
class ViewWmInventoryrecord extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'view_wm_inventoryrecord';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'warehouse_id',
        'location_id',
        'label_id',
        'labelno',
        'labeltype',
        'itemmaster_id',
        'itemcode',
        'description',
        'quantityuom',
        'quantity',
        'expirydate',
        'manufacturingdate',
        'lotnum',
        'loccode',
        'locationtype',
        'recordsource',
        'status',
        'createdby',
        'created_at',
        'pallet_id',
        'pallet_series_code',
        'total_unitweight',
        'rdescripition'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'quantity' => 'decimal:2',
        'expirydate' => 'datetime',
        'manufacturingdate' => 'datetime',
        'created_at' => 'datetime'
    ];

     public function scopePutawayItems(Builder $query, int $warehouseId)
    {
        return $query->where('warehouse_id', $warehouseId)
            ->where('locationtype', 'RECEIVING')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('wm_movement as mh')
                    ->whereRaw('mh.inventory_id = view_wm_inventoryrecord.inventory_id')
                    ->where('mh.movementcode', 'PA')
                    ->whereRaw('mh.receiptdetail_id = view_wm_inventoryrecord.receiptdetail_id');
            });
    }

    /**
     * Scope for putaway summary
     */
    public function scopePutawaySummary(Builder $query, int $warehouseId)
    {
        return $query->where('warehouse_id', $warehouseId)
            ->where('locationtype', 'RECEIVING')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('wm_movement as mh')
                    ->whereRaw('mh.inventory_id = view_wm_inventoryrecord.inventory_id')
                    ->where('mh.movementcode', 'PA')
                    ->whereRaw('mh.receiptdetail_id = view_wm_inventoryrecord.receiptdetail_id');
            })
            ->select(
                DB::raw('COUNT(*) as item_count'),
                DB::raw('SUM(CAST(quantity AS DECIMAL(10,2))) as total_quantity'),
                DB::raw('COUNT(DISTINCT itemcode) as unique_items')
            );
    }
}
