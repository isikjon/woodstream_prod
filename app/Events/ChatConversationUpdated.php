<?php

namespace App\Events;

use App\Models\ChatConversation;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChatConversationUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public ChatConversation $conversation
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('chat.conversation.' . $this->conversation->id),
            new Channel('chat.managers'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'conversation.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->conversation->id,
            'status' => $this->conversation->status,
            'unread_count' => $this->conversation->unread_count,
            'manager' => $this->conversation->manager ? [
                'id' => $this->conversation->manager->id,
                'name' => $this->conversation->manager->name,
            ] : null,
        ];
    }
}
