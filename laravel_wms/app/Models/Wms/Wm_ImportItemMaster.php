<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Model;

class Wm_ImportItemMaster extends Model
{
    protected $table = 'wm_importitemmaster';
    protected $fillable = [
        'warehouse_id',
        'itemcode',
        'referencecode',
        'description',
        'shortdesc',
        'type',
        'handlingunit',
        'abccode',
        'unitcost',
        'safestocklevel',
        'shelflife',
        'shelflifeunit',
        'salvagedays',
        'stockrestriction',
        'lotformat',
        'lotformatdate',
        'batchfindstrategy',
        'unitqtyperbatch',
        'eachuom',
        'eachqtyperhandlingunit',
        'handlingunitbarcode',
        'eachbarcode',
        'unitcontentuom',
        'unitcontentqty',
        'unitvolume',
        'unitweight',
        'minreplenishmentlvl',
        'maxreplenishmentqty',
        'eachreplenishmentlvl',
        'eachhureplenishmentqty',
        'caselocation',
        'eachlocation',
        'isbatchmanaged',
        'status',
    ];
    protected $primaryKey = 'id';
    public $timestamps = false;
}
