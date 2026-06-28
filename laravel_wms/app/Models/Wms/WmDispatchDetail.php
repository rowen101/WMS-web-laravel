<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Model;

class WmDispatchDetail extends Model
{
    protected $table = 'wm_dispatchdetail';

    protected $fillable = [
        'dispatchheader_id',
        'issuancedetail_id',
        'inventory',
        'itemmaster_id',
        'labelno',
        'description',
        'qtyserved',
        'qtyuom',
        'lotnum',
        'expirydate',
        'manufacturedate',
        'inventorystatus',
        'unitweight',
        'created_by',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'expirydate' => 'date',
        'manufacturedate' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];
}

