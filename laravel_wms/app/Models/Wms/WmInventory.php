<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WmInventory extends Model
{
    use HasFactory;

    protected $table = 'wm_inventory';

    protected $fillable = [
        'warehouse_id',
        'location_id',
        'label_id',
        'receiptdetail_id',
        'issuancedetail_id',
        'itemmaster_id',
        'lastmovement_id',
        'quantity',
        'quantityuom',
        'total_unitweight',
        'prioritydate',
        'expirydate',
        'manufacturingdate',
        'lotnum',
        'recordsource',
        'status',
        'quantityposted',
        'cyclecountqty',
        'createdby',
        'updatedby',
        'createdate',
        'updatedate'
    ];

    protected $casts = [
        'quantity' => 'decimal:8',
        'quantityposted' => 'decimal:8',
        'cyclecountqty' => 'decimal:8',
        'prioritydate' => 'datetime',
        'expirydate' => 'datetime',
        'manufacturingdate' => 'datetime',
        'createdate' => 'datetime',
        'updatedate' => 'datetime'
    ];

    /**
     * Get the warehouse that owns this inventory
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(WmWarehouse::class, 'warehouse_id');
    }

    /**
     * Get the location for this inventory
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(WmLocation::class, 'location_id');
    }

    /**
     * Get the receipt detail for this inventory
     */
    public function receiptDetail(): BelongsTo
    {
        return $this->belongsTo(WmReceiptdetail::class, 'receiptdetail_id');
    }

    /**
     * Get the item for this inventory
     */
    public function itemMaster(): BelongsTo
    {
        return $this->belongsTo(WmItemmaster::class, 'itemmaster_id');
    }

    /**
     * Get all movements for this inventory
     */
    public function movements(): HasMany
    {
        return $this->hasMany(WmMovement::class, 'inventory_id');
    }

    /**
     * Get the pallet series for this inventory
     */
    public function pallet(): BelongsTo
    {
        return $this->belongsTo(WmPalletSeries::class, 'pallet_id');
    }
}
