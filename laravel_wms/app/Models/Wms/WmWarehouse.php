<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WmWarehouse extends Model
{
    use HasFactory;

    protected $table = 'wm_warehouse';

    protected $fillable = [
        'code',
        'description',
        'warehouse_type',
        'address',
        'phone',
        'email',
        'isactive',
        'createdby',
        'updatedby',
        'created_at',
        'updated_at'


    ];

    protected $casts = [
        'isactive' => 'boolean',
    ];

    /**
     * Get all suppliers for this warehouse
     */
    public function suppliers(): HasMany
    {
        return $this->hasMany(WmSupplier::class, 'warehouse_id');
    }

    /**
     * Get all items for this warehouse
     */
    public function items(): HasMany
    {
        return $this->hasMany(WmItemmaster::class, 'warehouse_id');
    }

    /**
     * Get all locations for this warehouse
     */
    public function locations(): HasMany
    {
        return $this->hasMany(WmLocation::class, 'warehouse_id');
    }

    /**
     * Get all PO headers for this warehouse
     */
    public function poHeaders(): HasMany
    {
        return $this->hasMany(WmPoheader::class, 'warehouse_id');
    }

    /**
     * Get all receipt headers for this warehouse
     */
    public function receiptHeaders(): HasMany
    {
        return $this->hasMany(WmReceiptheader::class, 'warehouse_id');
    }

    /**
     * Get all inventory for this warehouse
     */
    public function inventory(): HasMany
    {
        return $this->hasMany(WmInventory::class, 'warehouse_id');
    }

    /**
     * Get all movements for this warehouse
     */
    public function movements(): HasMany
    {
        return $this->hasMany(WmMovement::class, 'warehouse_id');
    }

    /**
     * Get all warehouse settings
     */
    public function settings(): HasMany
    {
        return $this->hasMany(WmWarehousesetting::class, 'warehouse_id');
    }

    /**
     * Get all pallet series for this warehouse
     */
    public function palletSeries(): HasMany
    {
        return $this->hasMany(WmPalletSeries::class, 'warehouse_id');
    }
}
