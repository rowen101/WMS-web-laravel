<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WmTrucker extends Model
{
    use HasFactory;

    protected $table = 'wm_trucker';

    protected $fillable = [
        'truckercode',
        'truckername',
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