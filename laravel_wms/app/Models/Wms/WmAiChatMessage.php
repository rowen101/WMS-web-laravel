<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WmAiChatMessage extends Model
{
    use HasFactory;

    protected $table = 'wm_ai_chat_message';

    protected $fillable = [
        'session_id',
        'role',
        'content',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(WmAiChatSession::class, 'session_id');
    }
}

