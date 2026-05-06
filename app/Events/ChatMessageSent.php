<?php

namespace App\Events;

use App\Models\ChatMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChatMessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public ChatMessage $message
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('chat.conversation.' . $this->message->conversation_id),
            new Channel('chat.managers'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
            'sender_type' => $this->message->sender_type,
            'message' => $this->message->message,
            'created_at' => $this->message->created_at->format('H:i'),
            'manager' => $this->message->manager ? [
                'id' => $this->message->manager->id,
                'name' => $this->message->manager->name,
            ] : null,
            'attachments' => $this->message->attachments->map(fn ($a) => [
                'id' => $a->id,
                'type' => $a->type,
                'original_name' => $a->original_name,
                'url' => $a->url,
                'thumbnail_url' => $a->thumbnail_url,
            ]),
        ];
    }
}
