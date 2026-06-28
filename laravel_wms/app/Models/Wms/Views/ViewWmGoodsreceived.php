<?php

namespace App\Models\Wms\Views;

use Illuminate\Database\Eloquent\Model;

class ViewWmGoodsreceived extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'view_wm_goodsreceived';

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
        'receiptheader_id',
        'receiptno',
        'warehouse_id',
        'supplier_id',
        'supname',
        'receipttype',
        'referenceno',
        'documentno',
        'receiptdate',
        'duedate',
        'remarks',
        'status',
        'tracecode',
        'recordsource',
        'createdby',
        'updatedby',
        'created_at',
        'updated_at',
        'receiptdetail_id',
        'itemmaster_id',
        'ItemCode',
        'description',
        'qtyuom',
        'qtyordered',
        'qtyreceived',
        'qtydamaged',
        'qtyputaway',
        'total_unitweight'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'receiptdate' => 'datetime',
        'duedate' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'qtyordered' => 'decimal:2',
        'qtyreceived' => 'decimal:2',
        'qtydamaged' => 'decimal:2',
        'qtyputaway' => 'decimal:2'
    ];
}
