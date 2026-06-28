<?php

namespace App\Models\Wms\Views;

use Illuminate\Database\Eloquent\Model;

class ViewWmMovementpending extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'view_wm_movementpending';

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
        'movementtype',
        'quantity',
        'quantityuom',
        'fromlocation_id',
        'tolocation_id',
        'movementdate',
        'createdby',
        'updatedby',
        'createdate',
        'updated_at',
        'eachreplenishmentlvl',
        'locationfrom_code',
        'locationfrom_type',
        'locationto_code',
        'locationto_type',
        'total_unitweight'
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
        'quantity' => 'decimal:2',
        'movementdate' => 'datetime',
        'createdate' => 'datetime',
        'updated_at' => 'datetime',
        'eachreplenishmentlvl' => 'decimal:2'
    ];
}
