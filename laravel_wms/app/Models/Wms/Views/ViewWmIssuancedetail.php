<?php

namespace App\Models\Wms\Views;

use Illuminate\Database\Eloquent\Model;

class ViewWmIssuancedetail extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'view_wm_issuancedetail';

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
        'issuanceheader_id',
        'linnum',
        'itemmaster_id',
        'description',
        'qtyordered',
        'qtyuom',
        'qtyserved',
        'ItemCode',
        'lotnumrequired',
        'qtyallocated',
        'qtypicked'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'qtyordered' => 'decimal:2',
        'qtyserved' => 'decimal:2',
        'qtyallocated' => 'decimal:2',
        'qtypicked' => 'decimal:2'
    ];
}