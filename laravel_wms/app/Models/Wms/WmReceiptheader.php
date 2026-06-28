<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WmReceiptheader extends Model
{
    use HasFactory;

    protected $table = 'wm_receiptheader';

    protected $fillable = [
        'warehouse_id',
        'poheader_id',
        'supplier_id',
        'receiptno',
        'receiptdate',
        'receipttype',
        'referenceno',
        'documentno',
        'documentdate',
        'supname',
        'deliveryno',
        'trucker',
        'plateno',
        'cvno',
        'driver',
        'arrivaldate',
        'unloadingstart',
        'unloadingfinish',
        'remarks',
        'recordsource',
        'tracecode',
        'status',
        'createdby',
        'updatedby',
        'created_at',
        'updated_at'
    ];

    protected $casts = [
        'receiptdate' => 'datetime',
        'documentdate' => 'datetime',
        'arrivaldate' => 'datetime',
        'unloadingstart' => 'datetime',
        'unloadingfinish' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Get the warehouse that owns this receipt
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(WmWarehouse::class, 'warehouse_id');
    }

    /**
     * Get the PO header for this receipt
     */
    public function poHeader(): BelongsTo
    {
        return $this->belongsTo(WmPoheader::class, 'poheader_id');
    }

    /**
     * Get the supplier for this receipt
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(WmSupplier::class, 'supplier_id');
    }

    /**
     * Get all receipt details for this receipt header
     */
    public function receiptDetails(): HasMany
    {
        return $this->hasMany(WmReceiptdetail::class, 'receiptheader_id');
    }
}
