<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WmIssuanceHeader extends Model
{
    use HasFactory;

    protected $table = 'wm_issuanceheader';

    protected $fillable = [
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
        'total_orderweight',
        'status',
        'tracecode',
        'recordsource',
        'createdby',
        'updatedby',
        'created_at',
        'updated_at'
    ];

    protected $casts = [
        'transdate' => 'datetime',
        'duedate' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(WmWarehouse::class, 'warehouse_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(WmCustomer::class, 'customer_id');
    }

    public function issuanceDetails(): HasMany
    {
        return $this->hasMany(WmIssuanceDetail::class, 'issuanceheader_id');
    }

    public function viewIssuanceDetails(): HasMany
    {
        return $this->hasMany(Views\ViewWmIssuancedetail::class, 'issuanceheader_id');
    }
}
