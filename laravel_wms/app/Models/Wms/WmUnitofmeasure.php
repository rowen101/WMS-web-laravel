<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WmUnitofmeasure extends Model
{
    use HasFactory;

    protected $table = 'wm_unitofmeasure';

    protected $fillable = [
        'shortname',
        'longname',
        'uomtype',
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

    public function getCreatorAttribute(): ?string
    {
        return $this->createdby ?? null;
    }
}