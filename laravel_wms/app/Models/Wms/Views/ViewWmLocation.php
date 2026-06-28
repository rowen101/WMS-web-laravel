<?php

namespace App\Models\Wms\Views;

use Illuminate\Database\Eloquent\Model;

class ViewWmLocation extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'view_wm_location';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'warehouse_id',
        'loccode',
        'locationtype',
        'aisle',
        'bay',
        'level',
        'position',
        'drivezone',
        'picksequence',
        'putawaysequence',
        'maxweight',
        'maxvolume',
        'maxpallets',
        'islockout',
        'isactive',
        'createdby',
        'updatedby',
        'created_at',
        'updated_at'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'maxweight' => 'decimal:3',
        'maxvolume' => 'decimal:3',
        'islockout' => 'boolean',
        'isactive' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];
}
