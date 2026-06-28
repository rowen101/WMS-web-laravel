<?php

namespace App\Models\Wms\Views;

use Illuminate\Database\Eloquent\Model;

class ViewWmItemInventoryPivot extends Model
{
     protected $table = 'view_wm_item_inventory_pivot';

     /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'itemmaster_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'itemmaster_id',
        'warehouse_id',
        'itemcode',
        'description',
        'type',
        'handlingunit',
        'abccode',
        'unitqtyperbatch',
        'eachuom',
        'eachqtyperhandlingunit',
        'minreplenishmentlvl',
        'maxreplenishmentqty',
        'eachhureplenishmentqty',
        'eachreplenishmentlvl',
        'status',
        'shipping',
        'casepick',
        'receiving',
        'bulkstorage',
        'discrepancy',
        'damage',
        'bulkpick',
        'piecepick',
        'total_inventory_handlingunit',
        'casepick_each',
        'bulkstorage_each',
        'total_inventory_each',
        'replenishment_status',
        'stock_status'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'warehouse_id' => 'integer',
        'itemmaster_id' => 'integer',
        'unitqtyperbatch' => 'integer',
        'eachqtyperhandlingunit' => 'integer',
        'minreplenishmentlvl' => 'integer',
        'maxreplenishmentqty' => 'integer',
        'eachhureplenishmentqty' => 'integer',
        'eachreplenishmentlvl' => 'integer',
        'unitcost' => 'decimal:8',
        'shipping' => 'decimal:2',
        'casepick' => 'decimal:2',
        'receiving' => 'decimal:2',
        'bulkstorage' => 'decimal:2',
        'discrepancy' => 'decimal:2',
        'damage' => 'decimal:2',
        'bulkpick' => 'decimal:2',
        'piecepick' => 'decimal:2',
        'total_inventory_handlingunit' => 'decimal:2',
        'casepick_each' => 'decimal:2',
        'bulkstorage_each' => 'decimal:2',
        'total_inventory_each' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'total_value',
        'stock_value',
        'formatted_itemcode',
        'formatted_description'
    ];

    public function getFormattedItemcodeAttribute(): string
    {
        return trim((string)($this->itemcode ?? ''));
    }

    public function getFormattedDescriptionAttribute(): string
    {
        return trim((string)($this->description ?? ''));
    }

    public function getTotalValueAttribute(): float
    {
        $unitCost = (float)($this->unitcost ?? 0);
        $huQty = (float)($this->total_inventory_handlingunit ?? 0);
        $eachQty = (float)($this->total_inventory_each ?? 0);
        $eachPerHu = (float)($this->eachqtyperhandlingunit ?? 0);

        $eachCost = $eachPerHu > 0 ? ($unitCost / $eachPerHu) : 0.0;

        return ($huQty * $unitCost) + ($eachQty * $eachCost);
    }

    public function getStockValueAttribute(): float
    {
        return $this->total_value;
    }
}
