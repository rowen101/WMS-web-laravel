<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WmSupplier extends Model
{
    use HasFactory;

    protected $table = 'wm_supplier';

    protected $fillable = [
        'warehouse_id',
        'supcode',
        'supname',
        'isactive',
        'createdby',
        'updatedby',
        'createdate',
        'updatedate'
    ];

    protected $casts = [
        'isactive' => 'boolean',
        'createdate' => 'datetime',
        'updatedate' => 'datetime'
    ];

    /**
     * Get the warehouse that owns this supplier
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(WmWarehouse::class, 'warehouse_id');
    }

    /**
     * Get all PO headers for this supplier
     */
    public function poHeaders(): HasMany
    {
        return $this->hasMany(WmPoheader::class, 'supplier_id');
    }

    /**
     * Get all receipt headers for this supplier
     */
    public function receiptHeaders(): HasMany
    {
        return $this->hasMany(WmReceiptheader::class, 'supplier_id');
    }
    public function getCreatorAttribute(): ?string
    {
        return $this->createdby ?? null;
    }
}