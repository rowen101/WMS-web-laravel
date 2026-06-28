<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WmLocation extends Model
{
    use HasFactory;

    protected $table = 'wm_location';

    protected $fillable = [
        'warehouse_id',
        'room_id',
        'loccode',
        'locationgroup',
        'locationtype',
        'abccode',
        'description',
        'batchcapacity',
        'putawayorder',
        'isactive',
        'islockin',
        'islockout',
        'isoverflow',
        'isvirtual',
        'drivezone',
        'putawayorder',
        'createdby',
        'updatedby',
        'createdate',
        'updatedate'
    ];

    protected $casts = [
        'isactive' => 'boolean',
        'islockin' => 'boolean',
        'islockout' => 'boolean',
        'isoverflow' => 'boolean',
        'isvirtual' => 'boolean',
        'putawayorder' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Get the warehouse that owns this location
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(WmWarehouse::class, 'warehouse_id');
    }

    /**
     * Get the room that this location belongs to
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(WmRoom::class, 'room_id');
    }

    /**
     * Get all inventory records for this location
     */
    public function inventory(): HasMany
    {
        return $this->hasMany(WmInventory::class, 'location_id');
    }

    /**
     * Get all movements to this location
     */
    public function movementsTo(): HasMany
    {
        return $this->hasMany(WmMovement::class, 'locationto_id');
    }
    public function getCreatorAttribute(): ?string
    {
        return $this->createdby ?? null;
    }
}
