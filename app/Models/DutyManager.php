<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DutyManager extends Model
{
    protected $table = 'duty_managers';
    
    protected $connection = 'production';
    
    protected $fillable = [
        'name',
        'phone',
        'vk',
        'instagram',
        'telegram',
        'telegram_chat_id',
        'avatar_url',
        'is_active',
        'order'
    ];

    protected $casts = [
        'is_active' => 'boolean'
    ];

    public function schedules(): HasMany
    {
        return $this->hasMany(DutyManagerSchedule::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(ChatConversation::class, 'duty_manager_id');
    }

    public function activeConversations(): HasMany
    {
        return $this->hasMany(ChatConversation::class, 'duty_manager_id')
            ->where('status', 'active');
    }

    public function waitingConversations(): HasMany
    {
        return $this->hasMany(ChatConversation::class, 'duty_manager_id')
            ->where('status', 'waiting');
    }

    public function closedConversations(): HasMany
    {
        return $this->hasMany(ChatConversation::class, 'duty_manager_id')
            ->where('status', 'closed');
    }

    public function managerMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'manager_id')
            ->where('sender_type', 'manager');
    }

    public function participatingConversations(): BelongsToMany
    {
        return $this->belongsToMany(
            ChatConversation::class,
            'chat_conversation_participants',
            'manager_id',
            'conversation_id'
        )->withPivot('role')->withTimestamps();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('order')->orderBy('id');
    }

    public function getVkLinkAttribute()
    {
        if (!$this->vk) {
            return null;
        }

        $vk = trim($this->vk);
        if (str_starts_with($vk, 'http')) {
            return $vk;
        }
        $username = ltrim($vk, '@');
        return "https://vk.com/{$username}";
    }

    public function getInstagramLinkAttribute()
    {
        if (!$this->instagram) {
            return null;
        }
        
        $username = ltrim($this->instagram, '@');
        return "https://instagram.com/{$username}";
    }

    public function getTelegramLinkAttribute()
    {
        if (!$this->telegram) {
            return null;
        }
        
        $username = ltrim($this->telegram, '@');
        return "https://t.me/{$username}";
    }

    public function isTelegramConnected(): bool
    {
        return !empty($this->telegram_chat_id);
    }
}
