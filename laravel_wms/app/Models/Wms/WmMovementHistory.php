<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Model;

class WmMovementHistory extends Model
{
    protected $table = 'wm_movementhistory';

    protected $fillable = [
        'movement_id',
        'warehouse_id',
        'inventory_id',
        'issuancedetail_id',
        'picklist_id',
        'itemmaster_id',
        'locationfrom_id',
        'locationto_id',
        'labelfrom_id',
        'labelto_id',
        'labelnofrom',
        'movementcode',
        'moveqty',
        'moveuom',
        'moveqtyconfirmed',
        'lotnum',
        'lotnumconfirmed',
        'expirydate',
        'manufacturingdate',
        'moveupdatetime',
        'movedowndatetime',
        'movedby',
        'inventorystatus',
        'remarks',
        'total_unitweight',
        'status',
        'processingtype',
        'movementcreatedate',
        'movementcreatedby',
        'createdby',
        'createdate',
    ];
}
