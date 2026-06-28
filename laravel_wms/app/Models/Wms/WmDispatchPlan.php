<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Model;

class WmDispatchPlan extends Model
{
    protected $table = 'wm_dispatchplan';

    protected $fillable = [
        'dispatchheader_id',
        'issuanceheader_id',
        'plannedqty',
        'actualqty',
        'status',
        'remarks',
        'createdby',
        'updatedby',
    ];

    public function dispatchHeader()
    {
        return $this->belongsTo(WmDispatchHeader::class, 'dispatchheader_id');
    }

    public function issuanceHeader()
    {
        return $this->belongsTo(WmIssuanceHeader::class, 'issuanceheader_id');
    }
}
