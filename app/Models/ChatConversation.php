<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ChatConversation extends Model
{
    protected $connection = 'production';

    protected $fillable = [
        'session_id',
        'visitor_name',
        'visitor_email',
        'visitor_phone',
        'visitor_ip',
        'visitor_user_agent',
        'product_id',
        'product_name',
        'duty_manager_id',
        'telegram_message_id',
        'telegram_chat_id',
        'status',
        'chat_type',
        'access_mode',
        'chat_title',
        'chat_group',
        'created_by_user_id',
        'last_message_at',
        'manager_joined_at',
        'closed_at',
        'messages_count',
        'unread_count',
        'is_ai_enabled',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'manager_joined_at' => 'datetime',
        'closed_at' => 'datetime',
        'messages_count' => 'integer',
        'unread_count' => 'integer',
        'is_ai_enabled' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (ChatConversation $conversation): void {
            if (empty($conversation->session_id)) {
                $conversation->session_id = Str::uuid()->toString();
            }
        });
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(DutyManager::class, 'duty_manager_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(OldProduct::class, 'product_id');
    }

    public function inviteLinks(): HasMany
    {
        return $this->hasMany(ChatInviteLink::class, 'conversation_id');
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(
            DutyManager::class,
            'chat_conversation_participants',
            'conversation_id',
            'manager_id'
        )->withPivot('role')->withTimestamps();
    }

    public function events(): HasMany
    {
        return $this->hasMany(ChatConversationEvent::class, 'conversation_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeWaiting($query)
    {
        return $query->where('status', 'waiting');
    }

    public function scopeClosed($query)
    {
        return $query->where('status', 'closed');
    }

    public function scopeUnread($query)
    {
        return $query->where('unread_count', '>', 0);
    }

    public function scopeForManager($query, $managerId)
    {
        return $query->where('duty_manager_id', $managerId);
    }

    public function markAsRead(): void
    {
        $this->messages()
            ->where('sender_type', 'visitor')
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);
        
        $this->update(['unread_count' => 0]);
    }

    public function close(): void
    {
        $this->update([
            'status' => 'closed',
            'closed_at' => now(),
        ]);
    }

    public function assignManager(DutyManager $manager): void
    {
        $this->update([
            'duty_manager_id' => $manager->id,
            'manager_joined_at' => now(),
        ]);
    }

    public function getAverageResponseTimeAttribute(): ?int
    {
        $firstVisitorMessage = $this->messages()
            ->where('sender_type', 'visitor')
            ->orderBy('created_at')
            ->first();

        if (!$firstVisitorMessage) {
            return null;
        }

        $firstManagerResponse = $this->messages()
            ->where('sender_type', 'manager')
            ->where('created_at', '>', $firstVisitorMessage->created_at)
            ->orderBy('created_at')
            ->first();

        if (!$firstManagerResponse) {
            return null;
        }

        return $firstVisitorMessage->created_at->diffInSeconds($firstManagerResponse->created_at);
    }
}
