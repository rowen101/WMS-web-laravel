<?php

namespace App\Models\Wms\Views;

use Illuminate\Database\Eloquent\Model;

class ViewWmIssuancefulfillment extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'view_wm_issuancefulfillment';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'issuancedetail_id';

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
        'issuanceno',
        'warehouse_id',
        'issuancetype',
        'referenceno',
        'cusname',
        'status',
        'issuancedetail_id',
        'itemmaster_id',
        'description',
        'qtyordered',
        'qtyuom',
        'lotnumrequired',
        'cuscode',
        'inventory_id',
        'quantity',
        'quantityuom',
        'prioritydate',
        'expirydate',
        'lotnum',
        'issuanceheader_id',
        'customer_id',
        'label_id',
        'loccode',
        'locationtype',
        'ItemCode',
        'salvagedays',
        'freshness',
        'daystoexpiry',
        'inventory_usedqty',
        'location_id',
        'labelno',
        'qtyserved',
        'qtypicked',
        'qtyallocated',
        'receiptdetail_id',
        'handlingunit',
        'unitqtyperbatch',
        'availableqty'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'qtyordered' => 'decimal:2',
        'quantity' => 'decimal:2',
        'prioritydate' => 'datetime',
        'expirydate' => 'datetime',
        'freshness' => 'decimal:2',
        'inventory_usedqty' => 'decimal:2',
        'qtyserved' => 'decimal:2',
        'qtypicked' => 'decimal:2',
        'qtyallocated' => 'decimal:2',
        'unitqtyperbatch' => 'decimal:2',
        'availableqty' => 'decimal:2'
    ];
}