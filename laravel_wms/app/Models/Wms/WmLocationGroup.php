<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WmLocationGroup extends Model
{
   use HasFactory;

    protected $table = 'wm_locationgroup';

    protected $fillable = [
        'code',
        'description',
        'sortorder',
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

}
