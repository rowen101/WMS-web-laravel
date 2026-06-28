<?php

namespace App\Models\Wms\Views;

use Illuminate\Database\Eloquent\Model;

class ViewWmCyclecount extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'view_wm_cyclecount';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'inventory_id';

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
        'inventory_id',
        'warehouse_id',
        'location_id',
        'itemmaster_id',
        'label_id',
        'quantity',
        'quantityuom',
        'expirydate',
        'manufacturingdate',
        'createdby',
        'updatedby',
        'created_at',
        'updated_at',
        'loccode',
        'locationtype',
        'aisle',
        'bay',
        'level',
        'position',
        'drivezone',
        'picksequence',
        'putawaysequence',
        'maxweight',
        'maxvolume',
        'maxpallets',
        'islockout',
        'isactive',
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
        'labelno',
        'labeltype',
        'labelstatus'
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
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'maxweight' => 'decimal:3',
        'maxvolume' => 'decimal:3',
        'islockout' => 'boolean',
        'isactive' => 'boolean',
        'unitqtyperbatch' => 'decimal:2',
        'eachqtyperhandlingunit' => 'decimal:2',
        'minreplenishmentlvl' => 'decimal:2',
        'maxreplenishmentqty' => 'decimal:2',
        'eachhureplenishmentqty' => 'decimal:2',
        'safestocklevel' => 'decimal:2',
        'unitvolume' => 'decimal:3',
        'unitweight' => 'decimal:3',
        'eachreplenishmentlvl' => 'decimal:2'
    ];
}
