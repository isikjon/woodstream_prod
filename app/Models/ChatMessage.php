<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatMessage extends Model
{
    protected $connection = 'production';

    protected $fillable = [
        'conversation_id',
        'sender_type',
        'manager_id',
        'message',
        'is_read',
        'read_at',
        'is_ai',
        'telegram_status_chat_id',
        'telegram_status_message_id',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
        'is_ai' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::created(function (ChatMessage $message) {
            $conversation = $message->conversation;
            
            // Логируем создание сообщения для отладки
            file_put_contents(base_path('temp_ai.log'), "[".date('H:i:s')."] Message created: ID={$message->id}, Type={$message->sender_type}, Conv={$conversation->id}\n", FILE_APPEND);

            $updateData = [
                'last_message_at' => now(),
                'messages_count' => $conversation->messages_count + 1,
            ];

            if ($message->sender_type === 'visitor') {
                $updateData['unread_count'] = $conversation->unread_count + 1;
                
                // ЗАПУСК ИИ (если включен)
                try {
                    if ($conversation->is_ai_enabled && $conversation->chat_type === 'ai_test') {
                        file_put_contents(base_path('temp_ai.log'), "[".date('H:i:s')."] AI is ENABLED, dispatching job...\n", FILE_APPEND);
                        
                        // МГНОВЕННО ставим статус "печатает" в кэш для поллинга
                        \Illuminate\Support\Facades\Cache::put("chat_{$conversation->id}_ai_typing", true, 120);
                        
                        \App\Jobs\GenerateAiChatResponse::dispatch($conversation->id, $message->message)
                            ->onQueue('ai-chat');
                    } else {
                        file_put_contents(base_path('temp_ai.log'), "[".date('H:i:s')."] AI is disabled for this conversation\n", FILE_APPEND);
                    }
                } catch (\Throwable $e) {
                    file_put_contents(base_path('temp_ai.log'), "[".date('H:i:s')."] ERROR dispatching AI job: " . $e->getMessage() . "\n", FILE_APPEND);
                }
            }

            $conversation->update($updateData);
        });
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'conversation_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(DutyManager::class, 'manager_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ChatAttachment::class, 'message_id');
    }

    public function scopeFromVisitor($query)
    {
        return $query->where('sender_type', 'visitor');
    }

    public function scopeFromManager($query)
    {
        return $query->where('sender_type', 'manager');
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function markAsRead(): void
    {
        if (!$this->is_read) {
            $this->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }
    }

    public function isFromVisitor(): bool
    {
        return $this->sender_type === 'visitor';
    }

    public function isFromManager(): bool
    {
        return $this->sender_type === 'manager';
    }

    public function isSystemMessage(): bool
    {
        return $this->sender_type === 'system';
    }
}
