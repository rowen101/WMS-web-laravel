<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WmCustomer extends Model
{
    use HasFactory;

    protected $table = 'wm_customer';

    protected $fillable = [
        'cuscode',
        'cusname',
        'leadtime',
        'stockfreshness',
        'status',
        'createdby',
        'updatedby',
        'createdate',
        'updatedate'
    ];

    protected $casts = [
        'leadtime' => 'integer',
        'stockfreshness' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];


    /**
     * Accessor for the "creator" attribute used in appends.
     */
    public function getCreatorAttribute(): ?string
    {
        return $this->createdby ?? null;
    }
}
