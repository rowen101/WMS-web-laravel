<?php

namespace App\Models\Wms;

use App\Models\Wms\WmAiChatMessage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WmAiChatSession extends Model
{
    use HasFactory;

    protected $table = 'wm_ai_chat_session';

    protected $fillable = [
        'user_id',
        'warehouse_id',
        'title',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(WmAiChatMessage::class, 'session_id');
    }
}

