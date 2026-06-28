<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Model;

class Wm_ImportInventory extends Model
{
    protected $table = 'wm_importinventory';
    protected $fillable = [
        'warehouse_id',
        'itemcode',
        'quantity',
        'quantityuom',
        'manufacturingdate',
        'expirydate',
        'lotnum',
        'loccode',
        'totalunitweight',
    ];
    protected $primaryKey = 'warehouse_id';
    public $incrementing = false;
    public $timestamps = false;
}
