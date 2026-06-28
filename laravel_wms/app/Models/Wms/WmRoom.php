<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WmRoom extends Model
{
    use HasFactory;

    protected $table = 'wm_rooms';

    protected $fillable = [
        'uuid',
        'warehouse_id',
        'code',
        'description',
        'status',
        'createdby',
        'updatedby',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the warehouse that owns the room.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(WmWarehouse::class, 'warehouse_id');
    }

    /**
     * Get the locations in this room.
     */
    public function locations(): HasMany
    {
        return $this->hasMany(WmLocation::class, 'room_id');
    }
}
