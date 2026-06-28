<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WmReceiptdetail extends Model
{
    use HasFactory;

    protected $table = 'wm_receiptdetail';

    protected $fillable = [
        'receiptheader_id',
        'podetail_id',
        'itemmaster_id',
        'description',
        'qtyreceived',
        'qtyuom',
        'qtyconfirmed',
        'total_unitweight'
    ];

    protected $casts = [
        'linnum' => 'integer',
        'qtyreceived' => 'decimal:8',
        'qtyconfirmed' => 'decimal:8',
        'total_unitweight' => 'decimal:8'
    ];

    /**
     * Get the receipt header that owns this detail
     */
    public function receiptHeader(): BelongsTo
    {
        return $this->belongsTo(WmReceiptheader::class, 'receiptheader_id');
    }

    /**
     * Get the PO detail for this receipt detail
     */
    public function poDetail(): BelongsTo
    {
        return $this->belongsTo(WmPodetail::class, 'podetail_id');
    }

    /**
     * Get the item for this receipt detail
     */
    public function itemMaster(): BelongsTo
    {
        return $this->belongsTo(WmItemmaster::class, 'itemmaster_id');
    }

    /**
     * Get all inventory records for this receipt detail
     */
    public function inventory(): HasMany
    {
        return $this->hasMany(WmInventory::class, 'receiptdetail_id');
    }

    /**
     * Get all movements for this receipt detail
     */
    public function movements(): HasMany
    {
        return $this->hasMany(WmMovement::class, 'receiptdetail_id');
    }
}
