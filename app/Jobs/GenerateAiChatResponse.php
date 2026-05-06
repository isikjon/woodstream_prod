<?php

namespace App\Jobs;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\AiChatService;
use App\Services\PushNotificationService;
use App\Services\TelegramService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateAiChatResponse implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 180;

    public function __construct(
        protected int $conversationId,
        protected string $userMessage
    ) {}

    public function handle(AiChatService $aiService, TelegramService $telegramService, PushNotificationService $pushService): void
    {
        $conversation = ChatConversation::find($this->conversationId);
        
        if (!$conversation || !$conversation->is_ai_enabled) {
            return;
        }

        // ОТПРАВКА СТАТУСА "ПЕЧАТАЕТ" (через WebSocket и Cache для поллинга)
        \Illuminate\Support\Facades\Cache::put("chat_{$this->conversationId}_ai_typing", true, 60);
        try {
            broadcast(new \App\Events\AiTyping($this->conversationId, true));
        } catch (\Exception $e) {
            Log::error('Broadcast typing error: ' . $e->getMessage());
        }

        try {
            $aiResponse = $aiService->generateResponse($conversation, $this->userMessage);

            if ($aiResponse) {
                $message = ChatMessage::create([
                    'conversation_id' => $conversation->id,
                    'sender_type' => 'manager',
                    'is_ai' => true,
                    'message' => $aiResponse,
                ]);

                // ОТПРАВКА В БРАУЗЕР (WebSocket)
                try {
                    broadcast(new \App\Events\ChatMessageSent($message))->toOthers();
                } catch (\Exception $e) {
                    Log::error('Broadcast message error: ' . $e->getMessage());
                }

                $pushService->sendToConversationClient(
                    $conversation->id,
                    'ИИ-Консультант Woodstream',
                    $aiResponse,
                    ['conversation_id' => (string)$conversation->id, 'type' => 'chat_message']
                );

                $manager = $conversation->manager ?? app(\App\Services\ChatService::class)->getCurrentDutyManager();
                if ($manager && $manager->telegram_chat_id) {
                    $telegramService->sendMessage(
                        $manager->telegram_chat_id,
                        "🤖 <b>ИИ ответил клиенту:</b>\n\n{$aiResponse}\n\n<code>#CHAT{$conversation->id}</code>"
                    );
                }
            }
        } finally {
            // СНИМАЕМ СТАТУС "ПЕЧАТАЕТ"
            \Illuminate\Support\Facades\Cache::forget("chat_{$this->conversationId}_ai_typing");
            try {
                broadcast(new \App\Events\AiTyping($this->conversationId, false));
            } catch (\Exception $e) {}
        }
    }
}
