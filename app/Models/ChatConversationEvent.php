<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatConversationEvent extends Model
{
    protected $connection = 'production';

    protected $fillable = [
        'conversation_id',
        'event_type',
        'description',
        'actor_user_id',
        'actor_manager_id',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'conversation_id');
    }

    public function actorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function actorManager(): BelongsTo
    {
        return $this->belongsTo(DutyManager::class, 'actor_manager_id');
    }
}
