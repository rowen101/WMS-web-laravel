<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WmPodetail extends Model
{
    use HasFactory;

    protected $table = 'wm_podetail';

    protected $fillable = [
        'poheader_id',
        'itemmaster_id',
        'description',
        'qtypo',
        'qtyuom',
        'total_unitweight'

    ];

    protected $casts = [
        'linnum' => 'integer',
        'qtyordered' => 'decimal:8',
        'qtyreceived' => 'decimal:8',
        'unitcost' => 'decimal:8',
        'totalcost' => 'decimal:8',
        'total_unitweight' => 'decimal:8'

    ];

    /**
     * Get the PO header that owns this detail
     */
    public function poHeader(): BelongsTo
    {
        return $this->belongsTo(WmPoheader::class, 'poheader_id');
    }

    /**
     * Get the item for this PO detail
     */
    public function itemMaster(): BelongsTo
    {
        return $this->belongsTo(WmItemmaster::class, 'itemmaster_id');
    }

    /**
     * Get all receipt details for this PO detail
     */
    public function receiptDetails(): HasMany
    {
        return $this->hasMany(WmReceiptdetail::class, 'podetail_id');
    }
}
