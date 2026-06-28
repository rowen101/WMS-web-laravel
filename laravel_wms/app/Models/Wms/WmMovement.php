<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WmMovement extends Model
{
    use HasFactory;

    protected $table = 'wm_movement';

    protected $fillable = [
        'warehouse_id',
        'inventory_id',
        'receiptdetail_id',
        'issuancedetail_id',
        'transaction_id',
        'picklist_id',
        'locationto_id',
        'labelto_id',
        'movementcode',
        'moveqty',
        'moveuom',
        'moveupdatetime',
        'movedowndatetime',
        'movedby',
        'status',
        'processingtype',
        'total_unitweight',
        'createdby',
        'updatedby',
        'createdate',
        'updatedate',
        'qtyconfirmed',
        'lotconfirmed',
        'lotnum',
        'expirydate',
        'manufacturingdate',
        'inventorystatus',
        'issuanceno'
    ];

    protected $casts = [
        'moveqty' => 'decimal:3',
        'qtyconfirmed' => 'decimal:3',
        'moveupdatetime' => 'datetime',
        'movedowndatetime' => 'datetime',
        'createdate' => 'datetime',
        'updatedate' => 'datetime',
        'expirydate' => 'datetime',
        'manufacturingdate' => 'datetime'
    ];

    /**
     * Get the warehouse that owns this movement
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(WmWarehouse::class, 'warehouse_id');
    }

    /**
     * Get the inventory for this movement
     */
    public function inventory(): BelongsTo
    {
        return $this->belongsTo(WmInventory::class, 'inventory_id');
    }

    /**
     * Get the receipt detail for this movement
     */
    public function receiptDetail(): BelongsTo
    {
        return $this->belongsTo(WmReceiptdetail::class, 'receiptdetail_id');
    }

    public function issuanceDetail(): BelongsTo
    {
        return $this->belongsTo(WmIssuancedetail::class, 'issuancedetail_id');
    }

    /**
     * Get the location to for this movement
     */
    public function locationTo(): BelongsTo
    {
        return $this->belongsTo(WmLocation::class, 'locationto_id');
    }

    /**
     * Get the pallet series for this movement
     */
    public function pallet(): BelongsTo
    {
        return $this->belongsTo(WmPalletSeries::class, 'pallet_id');
    }
}
