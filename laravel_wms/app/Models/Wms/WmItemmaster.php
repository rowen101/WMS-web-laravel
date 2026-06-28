<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class WmItemmaster extends Model
{
    use HasFactory;

    protected $table = 'wm_itemmaster';

    protected $fillable = [
        'warehouse_id',
        'itemcode',
        'referencecode',
        'description',
        'shortdesc',
        'type',
        'handlingunit',
        'abccode',
        'unitcost',
        'safestocklevel',
        'shelflife',
        'shelflifeunit',
        'salvagedays',
        'stockrestriction',
        'lotformat',
        'lotformatdate',
        'batchfindstrategy',
        'unitqtyperbatch',
        'eachuom',
        'eachqtyperhandlingunit',
        'handlingunitbarcode',
        'eachbarcode',
        'unitcontentuom',
        'unitcontentqty',
        'unitvolume',
        'unitweight',
        'minreplenishmentlvl',
        'maxreplenishmentqty',
        'eachreplenishmentlvl',
        'eachhureplenishmentqty',
        'caselocation',
        'eachlocation',
        'isbatchmanaged',
        'status',
        'createdby',
        'updatedby',
        'createdate',
        'updatedate'
    ];

    protected $casts = [
        'unitcost' => 'decimal:8',
        'safestocklevel' => 'decimal:8',
        'shelflife' => 'integer',
        'isbatchmanaged' => 'boolean',
        'createdate' => 'datetime',
        'updatedate' => 'datetime',
        'unitqtyperbatch' => 'integer',
        'eachqtyperhandlingunit' => 'integer',
        'unitcontentqty' => 'integer',
        'unitvolume' => 'decimal:8',
        'unitweight' => 'decimal:8',
        'minreplenishmentlvl' => 'integer',
        'maxreplenishmentqty' => 'integer',
        'eachreplenishmentlvl' => 'integer',
        'eachhureplenishmentqty' => 'integer',
    ];

    protected $appends = ['isactive'];

    /**
     * Get the warehouse that owns this item
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(WmWarehouse::class, 'warehouse_id');
    }

    /**
     * Get all PO details for this item
     */
    public function poDetails(): HasMany
    {
        return $this->hasMany(WmPodetail::class, 'itemmaster_id');
    }

    /**
     * Get all receipt details for this item
     */
    public function receiptDetails(): HasMany
    {
        return $this->hasMany(WmReceiptdetail::class, 'itemmaster_id');
    }

    /**
     * Get all inventory records for this item
     */
    public function inventory(): HasMany
    {
        return $this->hasMany(WmInventory::class, 'itemmaster_id');
    }
    public function getCreatorAttribute(): ?string
    {
        return $this->createdby ?? null;
    }

    public function getIsactiveAttribute(): bool
    {
        return $this->status === 'A';
    }

    /**
     * Scope: Filter active items
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'A');
    }

    /**
     * Scope: Filter batch-managed items
     */
    public function scopeBatchManaged(Builder $query): Builder
    {
        return $query->where('isbatchmanaged', true);
    }

    
}
