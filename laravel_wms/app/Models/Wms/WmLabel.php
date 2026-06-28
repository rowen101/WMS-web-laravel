<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Model;

class WmLabel extends Model
{
    protected $table = 'wm_label';
    protected $primaryKey = 'id';
    public $timestamps = false; 

    protected $fillable = [
        'warehouse_id',
        'lastmovement_id',
        'referenceno',
        'labeltype',
        'remarks',
        'islock',
        'isvirtual',
        'printcount',
        'issysdefault',
        'printerId',
        'labelno',
        'createdby',
        'createdate'
    ];
}
