<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WmPrintingLayout extends Model
{
    use HasFactory;

    protected $table = 'wm_printinglayout';

    protected $fillable = [
        'warehouse_id',
        'layoutcode',
        'name',
        'layout',
        'canvas_width',
        'canvas_height',
        'isactive',
        'createdby',
        'updatedby',
    ];

    protected $casts = [
        'layout' => 'array',
        'isactive' => 'boolean',
        'canvas_width' => 'integer',
        'canvas_height' => 'integer',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(WmWarehouse::class, 'warehouse_id');
    }
}
