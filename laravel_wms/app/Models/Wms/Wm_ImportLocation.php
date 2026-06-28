<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Model;

class Wm_ImportLocation extends Model
{
    protected $table = 'wm_importlocation';
    protected $fillable = [
        'warehouse_id',
        'room',
        'loccode',
        'locationgroup',
        'locationtype',
        'abccode',
        'description',
        'batchcapacity',
        'isactive',
        'islockin',
        'islockout',
        'isoverflow',
        'isvirtual',
        'drivezone',
        'putawayorder',
    ];
    protected $primaryKey = 'id';
    public $timestamps = false;
}
