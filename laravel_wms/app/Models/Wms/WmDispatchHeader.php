<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Model;

class WmDispatchHeader extends Model
{
    protected $table = 'wm_dispatchheader';

    protected $fillable = [
        'warehouse_id',
        'dispatchno',
        'dispatchdate',
        'waybillno',
        'waybilldate',
        'truckercode',
        'trucktype',
        'driver',
        'plateno',
        'shipmode',
        'deliverydate',
        'departuredate',
        'route',
        'volume',
        'weight',
        'documentno',
        'amount',
        'loadingstart',
        'loadingfinish',
        'remarks',
        'status',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'loadingstart' => 'datetime',
        'loadingfinish' => 'datetime',
        'dispatchdate' => 'date',
        'waybilldate' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    // Relationships
    public function warehouse()
    {
        return $this->belongsTo(WmWarehouse::class, 'warehouse_id');
    }

    public function dispatchDetails()
    {
        return $this->hasMany(WmDispatchDetail::class, 'dispatchheader_id');
    }

    public function dispatchPlans()
    {
        return $this->hasMany(WmDispatchPlan::class, 'dispatchheader_id');
    }
}
