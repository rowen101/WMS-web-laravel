<?php

namespace App\Models\Wms\Views;

use Illuminate\Database\Eloquent\Model;

class ViewWmGoodsissued extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'view_wm_goodsissued';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'dispatchheader_id';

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
        'dispatchheader_id',
        'warehouse_id',
        'dispatchno',
        'dispatchdate',
        'dispatchtype',
        'status',
        'isactive',
        'createdby',
        'updatedby',
        'created_at',
        'updated_at',
        'dispatchplan_id',
        'issuanceheader_id',
        'issuancedetail_id',
        'itemmaster_id',
        'quantity',
        'quantityuom',
        'customer_id',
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
        'itemstatus',
        'locationtype',
        'abccode',
        'safestocklevel',
        'unitvolume',
        'unitweight',
        'eachreplenishmentlvl',
        'customercode',
        'customername',
        'customertype',
        'total_unitweight'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'dispatchdate' => 'datetime',
        'isactive' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'quantity' => 'decimal:2',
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
