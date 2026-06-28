<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WmIssuanceDetail extends Model
{
    use HasFactory;

    protected $table = 'wm_issuancedetail';

    protected $fillable = [
        'issuanceheader_id',
        'linnum',
        'itemmaster_id',
        'qtyordered',
        'qtyserved',
        'qtyuom',
        'lotnumrequired',
        'total_unitweight',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function issuanceHeader(): BelongsTo
    {
        return $this->belongsTo(WmIssuanceHeader::class, 'issuanceheader_id');
    }

    public function itemMaster(): BelongsTo
    {
        return $this->belongsTo(WmItemmaster::class, 'itemmaster_id');
    }
}
