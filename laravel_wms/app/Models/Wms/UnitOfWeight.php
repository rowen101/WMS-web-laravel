<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class UnitOfWeight extends Model
{
  use HasFactory;

    protected $fillable = [
        'uuid',
        'warehouse_id',
        'description',
        'short_desc',
    ];

    // Relationship with Warehouse
    public function warehouse()
    {
        return $this->belongsTo(WmWarehouse::class);
    }

    // Automatically generate UUID when creating
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }
}
