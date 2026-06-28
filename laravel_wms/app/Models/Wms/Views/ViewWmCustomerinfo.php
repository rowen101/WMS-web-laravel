<?php

namespace App\Models\Wms\Views;

use Illuminate\Database\Eloquent\Model;

class ViewWmCustomerinfo extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'view_wm_customerinfo';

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
        'customercode',
        'customername',
        'customertype',
        'isactive',
        'createdby',
        'updatedby',
        'created_at',
        'updatedate',
        'contactinfo_id',
        'contactname',
        'contacttype',
        'address1',
        'address2',
        'city',
        'state',
        'country',
        'zipcode',
        'phone',
        'email',
        'fax'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'isactive' => 'boolean',
        'created_at' => 'datetime',
        'updatedate' => 'datetime'
    ];
}
