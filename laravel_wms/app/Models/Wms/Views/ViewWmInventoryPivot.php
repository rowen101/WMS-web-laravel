<?php

namespace App\Models\Wms\Views;

use Illuminate\Database\Eloquent\Model;

class ViewWmInventoryPivot extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'view_wm_inventory_pivot';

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
        'abccode',
        'safestocklevel',
        'unitvolume',
        'unitweight',
        'eachreplenishmentlvl',
        'PICK',
        'RESERVE',
        'STAGE',
        'RECEIVING',
        'DAMAGE',
        'QUARANTINE',
        'SHIPPING'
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
        'eachreplenishmentlvl' => 'decimal:2',
        'PICK' => 'decimal:2',
        'RESERVE' => 'decimal:2',
        'STAGE' => 'decimal:2',
        'RECEIVING' => 'decimal:2',
        'DAMAGE' => 'decimal:2',
        'QUARANTINE' => 'decimal:2',
        'SHIPPING' => 'decimal:2'
    ];
}