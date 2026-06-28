<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WmTrucktype extends Model
{
    use HasFactory;

    protected $table = 'wm_trucktype';

    protected $fillable = [
        'typecode',
        'description',
        'handlingweight',
        'handlingvolume',
        'sortorder',
        'isactive',
        'createdby',
        'updatedby',
        'createdate',
        'updatedate'
    ];

    protected $casts = [
        'handlingweight' => 'decimal:2',
        'handlingvolume' => 'decimal:2',
        'sortorder' => 'integer',
        'isactive' => 'boolean',
        'createdate' => 'datetime',
        'updatedate' => 'datetime'
    ];
    public function getCreatorAttribute(): ?string
    {
        return $this->createdby ?? null;
    }
}
