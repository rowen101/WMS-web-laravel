<?php

namespace App\Models\Wms\Views;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ViewWmIteminventory extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'view_wm_iteminventory';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'itemmaster_id';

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
        'warehouse_id',
        'itemmaster_id',
        'ItemCode',
        'description',
        'type',
        'handlingunit',
        'unitqtyperbatch',
        'eachuom',
        'eachqtyperhandlingunit',
        'minreplenishmentlvl',
        'maxreplenishmentqty',
        'eachhureplenishmentqty',
        'caselocation',
        'eachlocation',
        'status',
        'locationtype',
        'abccode',
        'safestocklevel',
        'unitvolume',
        'unitweight',
        'Inventory',
        'quantityuom',
        'eachreplenishmentlvl'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'unitqtyperbatch' => 'decimal:2',
        'eachqtyperhandlingunit' => 'decimal:2',
        'minreplenishmentlvl' => 'decimal:2',
        'maxreplenishmentqty' => 'decimal:2',
        'eachhureplenishmentqty' => 'decimal:2',
        'safestocklevel' => 'decimal:2',
        'unitvolume' => 'decimal:3',
        'unitweight' => 'decimal:3',
        'Inventory' => 'decimal:2',
        'eachreplenishmentlvl' => 'decimal:2'
    ];

    /**
     * Scope: Filter by warehouse ID
     */
    public function scopeForWarehouse(Builder $query, $warehouseId): Builder
    {
        return $query
            ->join('wm_itemmaster', 'wm_itemmaster.id', '=', 'view_wm_iteminventory.itemmaster_id')
            ->whereRaw('view_wm_iteminventory.warehouse_id = ?', [$warehouseId]);
    }

    /**
     * Scope: Search by query string
     */
    public function scopeSearchByQuery(Builder $query, $searchQuery): Builder
    {
        return $query->where(function($q) use ($searchQuery) {
            $q->where('wm_itemmaster.itemcode', 'LIKE', "%{$searchQuery}%")
              ->orWhere('view_wm_iteminventory.description', 'LIKE', "%{$searchQuery}%")
              ->orWhere('wm_itemmaster.handlingunitbarcode', 'LIKE', "%{$searchQuery}%")
              ->orWhere('wm_itemmaster.eachbarcode', 'LIKE', "%{$searchQuery}%");
        });
    }

    /**
     * Scope: Add computed inventory counts
     */
    public function scopeWithInventoryCounts(Builder $query, $warehouseId): Builder
    {
        return $query->select([
            'view_wm_iteminventory.warehouse_id',
            'view_wm_iteminventory.itemmaster_id',
            'view_wm_iteminventory.ItemCode',
            'view_wm_iteminventory.description',
            'view_wm_iteminventory.handlingunit',
            'view_wm_iteminventory.shelflife',
            'view_wm_iteminventory.quantityuom',
            'view_wm_iteminventory.Inventory',
            'view_wm_iteminventory.safestocklevel',
            'view_wm_iteminventory.stockrestriction',
            'wm_itemmaster.handlingunitbarcode',
            'wm_itemmaster.eachbarcode',
            DB::raw("IFNULL((SELECT SUM(quantity) from wm_inventory
                       INNER JOIN wm_location ON wm_location.id = wm_inventory.location_id
                       where itemmaster_id = wm_itemmaster.id
                       AND quantityuom = wm_itemmaster.handlingunit
                       and warehouse_id = ?
                       AND wm_location.locationtype = 'BULKSTORAGE'), 0) as bulkstorage_inventoryonhand"),

            DB::raw("IFNULL((SELECT SUM(quantity) from wm_inventory
                       INNER JOIN wm_location ON wm_location.id = wm_inventory.location_id
                       where itemmaster_id = wm_itemmaster.id
                       AND quantityuom = wm_itemmaster.handlingunit
                       and warehouse_id = ?
                       AND wm_location.locationtype = 'CASEPICK'), 0) as casepick_inventoryonhand"),

            DB::raw("IFNULL((SELECT SUM(moveqty) from wm_movement
                       INNER JOIN wm_inventory ON wm_inventory.id = wm_movement.inventory_id
                       INNER JOIN wm_location ON wm_location.id = wm_movement.locationto_id
                       where wm_inventory.itemmaster_id = wm_itemmaster.id
                       AND wm_movement.moveuom = wm_itemmaster.handlingunit
                       and wm_movement.warehouse_id = ?
                       AND wm_location.locationtype = 'CASEPICK'), 0) as inventoryincoming")
        ])->addBinding([$warehouseId, $warehouseId, $warehouseId]);
    }
}
