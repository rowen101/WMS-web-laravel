<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WmPalletSeries extends Model
{
    use HasFactory;

    protected $table = 'wm_pallet_series';

    protected $fillable = [
        'uuid',
        'pallet_series_code',
        'description',
        'warehouse_id',
        'capacity',
        'location_type',
        'dimension_length',
        'dimension_width',
        'dimension_height',
        'isactive',
        'createdby',
        'updatedby',
        'created_at',
        'updated_at'
    ];

    protected $casts = [
        'isactive' => 'boolean',
        'capacity' => 'integer',
        'dimension_length' => 'float',
        'dimension_width' => 'float',
        'dimension_height' => 'float',
    ];

    /**
     * Get the warehouse that owns the pallet series
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(WmWarehouse::class, 'warehouse_id');
    }

    /**
     * Get all inventory items assigned to this pallet
     */
    public function inventory(): HasMany
    {
        return $this->hasMany(WmInventory::class, 'pallet_id');
    }

    /**
     * Get all movements assigned to this pallet
     */
    public function movements(): HasMany
    {
        return $this->hasMany(WmMovement::class, 'pallet_id');
    }
}
