<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\DutyManager;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
    public function __construct(
        protected TelegramService $telegramService
    ) {}

    public function handle(Request $request)
    {
        $data = $request->all();
        
        Log::info('Telegram webhook received', [
            'has_message' => isset($data['message']),
            'has_callback' => isset($data['callback_query']),
            'message_id' => $data['message']['message_id'] ?? null,
            'chat_id' => $data['message']['chat']['id'] ?? $data['callback_query']['message']['chat']['id'] ?? null,
            'text' => $data['message']['text'] ?? null,
            'has_reply' => isset($data['message']['reply_to_message']),
        ]);

        // Обработка callback кнопок (только для "Посмотреть товар")
        if (isset($data['callback_query'])) {
            return $this->handleCallback($data['callback_query']);
        }

        if (!isset($data['message'])) {
            Log::info('No message in webhook data');
            return response()->json(['ok' => true]);
        }

        $message = $data['message'];
        $chatId = $message['chat']['id'] ?? null;
        $text = $message['text'] ?? '';
        $username = $message['from']['username'] ?? null;
        $replyToMessage = $message['reply_to_message'] ?? null;

        if (!$chatId) {
            Log::warning('No chat_id in message');
            return response()->json(['ok' => true]);
        }

        if ($replyToMessage && $text && !str_starts_with($text, '/')) {
            Log::info('Processing reply message', [
                'chat_id' => $chatId,
                'text' => $text,
                'reply_to_message_id' => $replyToMessage['message_id'] ?? null,
            ]);
            return $this->handleReply(
                $chatId,
                $text,
                $replyToMessage,
                $username,
                $message['message_id'] ?? null
            );
        }

        if ($text === '/start' || str_starts_with($text, '/connect')) {
            return $this->handleConnect($chatId, $username);
        }

        if ($text === '/status') {
            return $this->handleStatus($chatId, $username);
        }

        if ($text === '/disconnect') {
            return $this->handleDisconnect($chatId, $username);
        }

        if ($text === '/chats') {
            return $this->handleListChats($chatId, $username);
        }

        $this->telegramService->sendMessage($chatId, 
            "👋 Привет!\n\n" .
            "Доступные команды:\n" .
            "/connect — подключить уведомления\n" .
            "/chats — активные чаты\n" .
            "/status — статус подключения\n" .
            "/disconnect — отключить\n\n" .
            "💡 Чтобы ответить клиенту - просто сделайте Reply на его сообщение"
        );

        return response()->json(['ok' => true]);
    }
    
    protected function handleCallback($callbackQuery)
    {
        $callbackId = $callbackQuery['id'];
        $data = $callbackQuery['data'] ?? '';
        $chatId = $callbackQuery['message']['chat']['id'] ?? null;
        
        Log::info('Callback received', [
            'callback_id' => $callbackId,
            'data' => $data,
            'chat_id' => $chatId,
        ]);
        
        if (!$chatId) {
            return response()->json(['ok' => true]);
        }
        
        // view_product_123 - открыть товар
        if (str_starts_with($data, 'view_product_')) {
            $productId = (int) str_replace('view_product_', '', $data);
            $productUrl = "https://woodstream.online/products/{$productId}";
            
            $this->telegramService->answerCallback($callbackId, "Открываю товар...", false);
            $this->telegramService->sendMessage($chatId, "🔗 Ссылка на товар:\n{$productUrl}");
            
            return response()->json(['ok' => true]);
        }
        
        return response()->json(['ok' => true]);
    }
    
    protected function handleReply($chatId, $text, $replyToMessage, $username, $telegramMessageId = null)
    {
        Log::info('Telegram reply received', [
            'chat_id' => $chatId,
            'text' => $text,
            'reply_message_id' => $replyToMessage['message_id'] ?? null,
        ]);

        $manager = DutyManager::where('telegram_chat_id', (string) $chatId)->first();
        
        if (!$manager) {
            Log::warning('Manager not found for chat_id', ['chat_id' => $chatId]);
            $this->telegramService->sendMessage($chatId,
                "❌ Вы не подключены как менеджер.\n" .
                "Используйте /connect для подключения."
            );
            return response()->json(['ok' => true]);
        }

        $conversation = null;
        
        $replyText = $replyToMessage['text'] ?? $replyToMessage['caption'] ?? '';
        if (preg_match('/#CHAT(\d+)/', $replyText, $matches)) {
            $conversationId = (int) $matches[1];
            $conversation = ChatConversation::find($conversationId);
            
            if ($conversation && $conversation->status === 'closed') {
                Log::info('Conversation found by #CHAT tag but is closed', [
                    'conversation_id' => $conversationId,
                ]);
                $this->telegramService->sendMessage($chatId,
                    "❌ Этот чат уже закрыт.\n\nИспользуйте /chats чтобы посмотреть активные чаты."
                );
                return response()->json(['ok' => true]);
            }
            
            if ($conversation) {
                Log::info('Conversation found by #CHAT tag', [
                    'conversation_id' => $conversation->id,
                    'visitor_name' => $conversation->visitor_name,
                ]);
            }
        }

        if (!$conversation) {
            $replyMessageId = $replyToMessage['message_id'] ?? null;
            
            Log::info('Trying fallback conversation lookup', [
                'telegram_message_id' => $replyMessageId,
                'telegram_chat_id' => $chatId,
                'manager_id' => $manager->id,
            ]);
            
            if ($replyMessageId) {
                $conversation = ChatConversation::where('telegram_message_id', (string) $replyMessageId)
                    ->where('telegram_chat_id', (string) $chatId)
                    ->first();
            }
        }

        if (!$conversation) {
            $conversation = ChatConversation::where('duty_manager_id', $manager->id)
                ->whereIn('status', ['active', 'waiting'])
                ->orderByDesc('last_message_at')
                ->first();
        }

        if (!$conversation) {
            Log::warning('Conversation not found for reply', [
                'chat_id' => $chatId,
                'manager_id' => $manager->id,
                'reply_text_excerpt' => mb_substr($replyText, 0, 100),
            ]);
            
            $this->telegramService->sendMessage($chatId,
                "❌ Чат не найден.\n\n" .
                "Возможно, он уже закрыт. Используйте /chats чтобы посмотреть активные чаты."
            );
            return response()->json(['ok' => true]);
        }

        if (!$conversation->duty_manager_id) {
            $conversation->update(['duty_manager_id' => $manager->id]);
        }

        $chatMessage = ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'manager',
            'manager_id' => $manager->id,
            'message' => $text,
        ]);

        Log::info('Manager reply saved to conversation', [
            'message_id' => $chatMessage->id,
            'conversation_id' => $conversation->id,
            'manager_id' => $manager->id,
            'manager_name' => $manager->name,
            'visitor_name' => $conversation->visitor_name,
        ]);

        app(\App\Services\ChatService::class)->createTelegramDeliveryStatus(
            $conversation,
            $chatMessage,
            (string) $chatId,
            $telegramMessageId
        );

        return response()->json(['ok' => true]);
    }

    protected function handleConnect($chatId, $username)
    {
        if (!$username) {
            $this->telegramService->sendMessage($chatId,
                "❌ У вас не установлен username в Telegram.\n\n" .
                "Установите username в настройках и попробуйте снова."
            );
            return response()->json(['ok' => true]);
        }

        $manager = DutyManager::where('telegram', '@' . $username)
            ->orWhere('telegram', $username)
            ->first();

        if (!$manager) {
            $this->telegramService->sendMessage($chatId,
                "❌ Менеджер @{$username} не найден в системе.\n\n" .
                "Попросите администратора добавить ваш Telegram в профиль менеджера."
            );
            return response()->json(['ok' => true]);
        }

        $manager->update(['telegram_chat_id' => (string) $chatId]);

        $this->telegramService->sendMessage($chatId,
            "✅ Подключено!\n\n" .
            "👤 {$manager->name}\n\n" .
            "Теперь вы будете получать сообщения от клиентов.\n" .
            "Чтобы ответить — просто сделайте reply на сообщение клиента."
        );

        return response()->json(['ok' => true]);
    }

    protected function handleStatus($chatId, $username)
    {
        $manager = DutyManager::where('telegram_chat_id', (string) $chatId)->first();

        if (!$manager) {
            $this->telegramService->sendMessage($chatId, "❌ Вы не подключены. Используйте /connect");
            return response()->json(['ok' => true]);
        }

        $activeChats = ChatConversation::where('duty_manager_id', $manager->id)
            ->whereIn('status', ['active', 'waiting'])
            ->count();

        $unread = ChatConversation::where('duty_manager_id', $manager->id)
            ->where('unread_count', '>', 0)
            ->count();

        $this->telegramService->sendMessage($chatId,
            "📊 Статус\n\n" .
            "👤 {$manager->name}\n" .
            "💬 Активных чатов: {$activeChats}\n" .
            "🔔 Непрочитанных: {$unread}\n\n" .
            "✅ Уведомления включены"
        );

        return response()->json(['ok' => true]);
    }

    protected function handleListChats($chatId, $username)
    {
        $manager = DutyManager::where('telegram_chat_id', (string) $chatId)->first();

        if (!$manager) {
            $this->telegramService->sendMessage($chatId, "❌ Вы не подключены. Используйте /connect");
            return response()->json(['ok' => true]);
        }

        $chats = ChatConversation::whereIn('status', ['active', 'waiting'])
            ->where(function ($q) use ($manager) {
                $q->where('duty_manager_id', $manager->id)
                    ->orWhereNull('duty_manager_id');
            })
            ->orderByDesc('last_message_at')
            ->limit(10)
            ->get();

        if ($chats->isEmpty()) {
            $this->telegramService->sendMessage($chatId, "📭 Нет активных чатов");
            return response()->json(['ok' => true]);
        }

        $text = "💬 <b>Активные чаты:</b>\n\n";
        
        foreach ($chats as $index => $chat) {
            $name = $chat->visitor_name ?: 'Гость';
            $phone = $chat->visitor_phone ?: '—';
            $unread = $chat->unread_count > 0 ? " 🔴" : "";
            $product = $chat->product_name ? "\n   📦 " . mb_substr($chat->product_name, 0, 40) : "";
            
            $text .= ($index + 1) . ". {$name}{$unread}\n";
            $text .= "   📱 {$phone}{$product}\n\n";
        }

        $text .= "💡 Чтобы ответить - сделайте Reply на сообщение клиента";
        
        $this->telegramService->sendMessage($chatId, $text);

        return response()->json(['ok' => true]);
    }

    protected function handleDisconnect($chatId, $username)
    {
        $manager = DutyManager::where('telegram_chat_id', (string) $chatId)->first();

        if ($manager) {
            $manager->update(['telegram_chat_id' => null]);
        }

        $this->telegramService->sendMessage($chatId,
            "✅ Уведомления отключены.\n\n" .
            "/connect — подключить снова"
        );

        return response()->json(['ok' => true]);
    }
}
