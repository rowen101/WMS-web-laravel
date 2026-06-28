<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WmWarehousesetting extends Model
{
    use HasFactory;

    protected $table = 'wm_warehousesetting';

    protected $fillable = [
        'warehouse_id',
        'groupcode',
        'code',
        'description',
        'valuedatatype',
        'settingvalue',
        'createdby',
        'updatedby',
        'createdate',
        'updatedate'
    ];

    protected $casts = [
        'createdate' => 'datetime',
        'updatedate' => 'datetime'
    ];

    /**
     * Get the warehouse that owns this setting
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(WmWarehouse::class, 'warehouse_id');
    }
}