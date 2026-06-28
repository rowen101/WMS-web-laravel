<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WmTransactionCode extends Model
{
    use HasFactory;

    protected $table = 'wm_transaction_code';

    protected $fillable = [
        'transaction_name',
        'transaction_key',
        'identitycode',
        'description',
        'sortorder',
        'isactive',
        'createdby',
        'updatedby',
        'createdate',
        'updatedate'
    ];

    protected $casts = [
        'sortorder' => 'integer',
        'isactive' => 'boolean',
        'createdate' => 'datetime',
        'updatedate' => 'datetime'
    ];
}