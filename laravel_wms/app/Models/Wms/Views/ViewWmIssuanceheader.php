<?php

namespace App\Models\Wms\Views;

use Illuminate\Database\Eloquent\Model;

class ViewWmIssuanceheader extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'view_wm_issuanceheader';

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
        'issuanceno',
        'warehouse_id',
        'customer_id',
        'issuancetype',
        'referenceno',
        'documentno',
        'transdate',
        'duedate',
        'cusname',
        'remarks',
        'status',
        'tracecode',
        'recordsource',
        'createdby',
        'updatedby',
        'created_at',
        'updated_at',
        'totalordered',
        'totalallocated',
        'totalpicked',
        'totalserved'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'transdate' => 'datetime',
        'duedate' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'totalordered' => 'decimal:2',
        'totalallocated' => 'decimal:2',
        'totalpicked' => 'decimal:2',
        'totalserved' => 'decimal:2'
    ];
}
