<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Model;

class Wm_ImportCustomer extends Model
{
    protected $table = 'wm_importcustomer';
    protected $fillable = [
        'cuscode',
        'cusname',
        'leadtime',
        'stockfreshness',
        'status',
    ];
    protected $primaryKey = 'id';
    public $timestamps = false;
}
