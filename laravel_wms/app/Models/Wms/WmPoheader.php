<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WmPoheader extends Model
{
    use HasFactory;

    protected $table = 'wm_poheader';

    protected $fillable = [
        'warehouse_id',
        'supplier_id',
        'pono',
        'podate',
        'referenceno',
        'documentno',
        'supname',
        'deliveryno',
        'trucker',
        'plateno',
        'cvno',
        'driver',
        'expecteddate',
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
        'podate' => 'datetime',
        'expecteddate' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Get the warehouse that owns this PO
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(WmWarehouse::class, 'warehouse_id');
    }

    /**
     * Get the supplier for this PO
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(WmSupplier::class, 'supplier_id');
    }

    /**
     * Get all PO details for this PO header
     */
    public function poDetails(): HasMany
    {
        return $this->hasMany(WmPodetail::class, 'poheader_id');
    }

    /**
     * Get all receipt headers for this PO
     */
    public function receiptHeaders(): HasMany
    {
        return $this->hasMany(WmReceiptheader::class, 'poheader_id');
    }
}
