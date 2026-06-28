<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WmAiArtifact extends Model
{
    use HasFactory;

    protected $table = 'wm_ai_artifact';

    protected $fillable = [
        'user_id',
        'warehouse_id',
        'session_id',
        'type',
        'title',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
        'warehouse_id' => 'integer',
        'session_id' => 'integer',
        'user_id' => 'integer',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(WmAiChatSession::class, 'session_id');
    }
}

