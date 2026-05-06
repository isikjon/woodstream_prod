<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\DutyManager;
use App\Models\ChatInviteLink;

if (!function_exists('tg_api_base')) {
    function tg_api_base(): string
    {
        return rtrim(config('services.telegram.api_url', 'https://api.telegram.org'), '/');
    }
}

if (!function_exists('tg_public_blog_import_enabled')) {
    function tg_public_blog_import_enabled(): bool
    {
        return (bool) config('services.telegram.public_blog_import_enabled', false);
    }
}

app()->singleton(\App\Services\TelegramService::class, function ($app) {
    return new class extends \App\Services\TelegramService {
        public function __construct()
        {
            parent::__construct();
        }

        public function sendChatNotification($chatId, $conversationId, $visitorName, $message, $productName = null)
        {
            $text = "💬 <b>Новое сообщение</b>\n\n";
            
            if ($visitorName) {
                $text .= "👤 {$visitorName}\n";
            } else {
                $text .= "👤 Гость\n";
            }
            
            if ($productName) {
                $text .= "📦 " . mb_substr($productName, 0, 50) . "\n";
            }
            
            $text .= "\n{$message}";
            $text .= "\n\n<code>#CHAT{$conversationId}</code>";

            $keyboard = [];
            
            if ($productName) {
                $conversation = ChatConversation::find($conversationId);
                if ($conversation && $conversation->product_id) {
                    $productUrl = "https://woodstream.online/shop/{$conversation->product_id}/" . \Str::slug($productName);
                    $keyboard[] = [
                        ['text' => '📦 Посмотреть товар', 'url' => $productUrl]
                    ];
                }
            }

            if (!empty($keyboard)) {
                $messageId = $this->sendMessageWithKeyboard($chatId, $text, $keyboard);
            } else {
                $messageId = $this->sendMessage($chatId, $text);
            }

            if ($messageId && is_numeric($messageId)) {
                Log::info('Chat notification sent with #CHAT tag', [
                    'conversation_id' => $conversationId,
                    'telegram_message_id' => $messageId,
                    'telegram_chat_id' => $chatId,
                ]);
            }

            return $messageId;
        }
    };
});

app()->singleton(\App\Services\ChatService::class, function ($app) {
    return new class($app->make(\App\Services\TelegramService::class)) extends \App\Services\ChatService {
        public function __construct(\App\Services\TelegramService $telegramService)
        {
            parent::__construct($telegramService);
        }

        protected function notifyManager(ChatConversation $conversation, ChatMessage $message): void
        {
            // Приоритет: назначенный менеджер → текущий дежурный → все активные (крайний fallback)
            $target = $conversation->manager ?? $this->getCurrentDutyManager();

            if ($target && $target->telegram_chat_id) {
                try {
                    $this->telegramService->sendChatNotification(
                        $target->telegram_chat_id,
                        $conversation->id,
                        $conversation->visitor_name,
                        $message->message,
                        $conversation->product_name
                    );
                    Log::info('Chat notification sent to duty manager', [
                        'conversation_id' => $conversation->id,
                        'manager_id'      => $target->id,
                        'manager_name'    => $target->name,
                    ]);
                } catch (\Exception $e) {
                    Log::error('Telegram notification error (duty): ' . $e->getMessage());
                }
                return; // уведомлили дежурного — больше никому не шлём
            }

            // Крайний fallback: дежурного нет или у него нет Telegram — шлём всем активным
            $fallback = DutyManager::whereNotNull('telegram_chat_id')->where('is_active', true)->get();
            foreach ($fallback as $manager) {
                try {
                    $this->telegramService->sendChatNotification(
                        $manager->telegram_chat_id,
                        $conversation->id,
                        $conversation->visitor_name,
                        $message->message,
                        $conversation->product_name
                    );
                } catch (\Exception $e) {
                    Log::error('Telegram notification error (fallback): ' . $e->getMessage());
                }
            }

            Log::warning('Chat notification: no duty manager with Telegram, notified all active', [
                'conversation_id' => $conversation->id,
                'fallback_count'  => $fallback->count(),
            ]);
        }
    };
});

Route::post('/api/chat/start', function (\Illuminate\Http\Request $request) {
    $request->validate([
        'name' => 'nullable|string|max:255',
        'email' => 'nullable|email|max:255',
        'phone' => 'nullable|string|max:50',
        'product_id' => 'nullable|integer',
        'product_name' => 'nullable|string|max:255',
        'conversation_id' => 'nullable|integer',
        'invite_token' => 'nullable|string|max:120',
    ]);

    $chatService = app(\App\Services\ChatService::class);
    $inviteToken = trim((string) $request->input('invite_token', ''));
    $inviteLink = null;

    if ($inviteToken !== '') {
        $inviteLink = ChatInviteLink::where('token', $inviteToken)->first();
        if (!$inviteLink || !$inviteLink->isUsable()) {
            return response()->json([
                'success' => false,
                'error' => 'Invite link is invalid or expired',
                'code' => 'invite_invalid',
            ], 403);
        }
    }

    $existingConversationId = $request->input('conversation_id');
    
    if ($existingConversationId) {
        $existingConversation = ChatConversation::find($existingConversationId);
        if ($existingConversation && $existingConversation->status !== 'closed') {
            if ($inviteLink && (int) ($inviteLink->conversation_id ?? 0) !== (int) $existingConversation->id) {
                return response()->json([
                    'success' => false,
                    'error' => 'Conversation does not belong to this invite link',
                    'code' => 'invite_conversation_mismatch',
                ], 403);
            }

            if ($request->input('product_id') && !$existingConversation->product_id) {
                $existingConversation->update([
                    'product_id' => $request->input('product_id'),
                    'product_name' => $request->input('product_name'),
                ]);
            }

            if ($inviteLink && empty($existingConversation->visitor_name) && !empty(trim((string) $request->input('name', '')))) {
                $existingConversation->update([
                    'visitor_name' => $request->input('name'),
                ]);
            }

            $assignedManager = $existingConversation->manager;
            $currentManager = $chatService->getCurrentDutyManager();
            $displayManager = $assignedManager ?: $currentManager;
            
            return response()->json([
                'success' => true,
                'conversation_id' => $existingConversation->id,
                'status' => $existingConversation->status,
                'manager' => $displayManager ? ['name' => $displayManager->name, 'avatar' => null] : null,
                'conversation' => [
                    'visitor_name' => $existingConversation->visitor_name,
                    'visitor_phone' => $existingConversation->visitor_phone,
                ],
            ]);
        }
    }

    if ($inviteLink && $inviteLink->conversation_id) {
        $conversation = ChatConversation::find($inviteLink->conversation_id);
        if ($conversation) {
            if ($conversation->status === 'closed') {
                $conversation->update([
                    'status' => 'waiting',
                    'closed_at' => null,
                ]);
            }

            $updateData = [];
            if (empty($conversation->visitor_name) && !empty(trim((string) $request->input('name', '')))) {
                $updateData['visitor_name'] = $request->input('name');
            }
            if (empty($conversation->visitor_email) && !empty(trim((string) $request->input('email', '')))) {
                $updateData['visitor_email'] = $request->input('email');
            }
            if (empty($conversation->visitor_phone) && !empty(trim((string) $request->input('phone', '')))) {
                $updateData['visitor_phone'] = $request->input('phone');
            }
            if (!empty($updateData)) {
                $conversation->update($updateData);
                $conversation->refresh();
            }

            $assignedManager = $conversation->manager;
            $currentManager = $chatService->getCurrentDutyManager();
            $displayManager = $assignedManager ?: $currentManager;

            return response()->json([
                'success' => true,
                'conversation_id' => $conversation->id,
                'status' => $conversation->status,
                'manager' => $displayManager ? ['name' => $displayManager->name, 'avatar' => null] : null,
                'conversation' => [
                    'visitor_name' => $conversation->visitor_name,
                    'visitor_phone' => $conversation->visitor_phone,
                ],
            ]);
        }
    }

    if ($inviteLink && $inviteLink->require_name && empty(trim((string) $request->input('name', '')))) {
        return response()->json([
            'success' => false,
            'error' => 'Name is required for this invite link',
            'code' => 'invite_name_required',
        ], 422);
    }

    $dutyManager = $chatService->getCurrentDutyManager();

    $conversation = ChatConversation::create([
        'session_id' => \Illuminate\Support\Str::uuid()->toString(),
        'visitor_name' => $request->input('name'),
        'visitor_email' => $request->input('email'),
        'visitor_phone' => $request->input('phone'),
        'visitor_ip' => $request->ip(),
        'visitor_user_agent' => $request->userAgent(),
        'product_id' => $request->input('product_id'),
        'product_name' => $request->input('product_name'),
        'duty_manager_id' => $dutyManager?->id,
        'chat_type' => $inviteLink ? 'external_private' : 'website_open',
        'access_mode' => $inviteLink ? 'invite_only' : 'open',
        'chat_title' => $inviteLink?->name,
        'chat_group' => $inviteLink?->chat_group,
        'status' => 'waiting',
    ]);

    if ($inviteLink) {
        $inviteLink->update([
            'conversation_id' => $conversation->id,
        ]);
        $inviteLink->increment('uses_count');
    }

    Log::info('New chat started, duty manager assigned', [
        'conversation_id' => $conversation->id,
        'duty_manager_id' => $dutyManager?->id,
        'duty_manager_name' => $dutyManager?->name,
    ]);

    return response()->json([
        'success' => true,
        'conversation_id' => $conversation->id,
        'status' => $conversation->status,
        'manager' => $dutyManager ? ['name' => $dutyManager->name, 'avatar' => null] : null,
        'conversation' => [
            'visitor_name' => $conversation->visitor_name,
            'visitor_phone' => $conversation->visitor_phone,
        ],
    ]);
})->name('chat.start.fixed');

Route::post('/api/telegram/webhook', function (\Illuminate\Http\Request $request) {
    $data = $request->all();
    $telegramService = app(\App\Services\TelegramService::class);

    Log::info('Telegram webhook received (fixed handler v2)', [
        'has_message' => isset($data['message']),
        'has_callback' => isset($data['callback_query']),
    ]);

    if (isset($data['callback_query'])) {
        $callbackQuery = $data['callback_query'];
        $callbackId = $callbackQuery['id'];
        $cbData = $callbackQuery['data'] ?? '';
        $cbChatId = $callbackQuery['message']['chat']['id'] ?? null;

        if ($cbChatId && str_starts_with($cbData, 'view_product_')) {
            $productId = (int) str_replace('view_product_', '', $cbData);
            $productUrl = "https://woodstream.online/products/{$productId}";
            $telegramService->answerCallback($callbackId, "Открываю товар...", false);
            $telegramService->sendMessage($cbChatId, "🔗 Ссылка на товар:\n{$productUrl}");
        }
        return response()->json(['ok' => true]);
    }

    if (!isset($data['message'])) {
        return response()->json(['ok' => true]);
    }

    $message = $data['message'];
    $chatId = $message['chat']['id'] ?? null;
    $text = $message['text'] ?? '';
    $username = $message['from']['username'] ?? null;
    $replyToMessage = $message['reply_to_message'] ?? null;

    if (!$chatId) {
        return response()->json(['ok' => true]);
    }

    if ($replyToMessage && $text && !str_starts_with($text, '/')) {
        $manager = DutyManager::where('telegram_chat_id', (string) $chatId)->first();

        if (!$manager) {
            $telegramService->sendMessage($chatId,
                "❌ Вы не подключены как менеджер.\nИспользуйте /connect для подключения."
            );
            return response()->json(['ok' => true]);
        }

        $conversation = null;

        $replyText = $replyToMessage['text'] ?? $replyToMessage['caption'] ?? '';
        if (preg_match('/#CHAT(\d+)/', $replyText, $matches)) {
            $conversationId = (int) $matches[1];
            $conversation = ChatConversation::find($conversationId);

            if ($conversation && $conversation->status === 'closed') {
                $telegramService->sendMessage($chatId,
                    "❌ Этот чат уже закрыт.\nИспользуйте /chats чтобы посмотреть активные чаты."
                );
                return response()->json(['ok' => true]);
            }

            if ($conversation) {
                Log::info('Conversation found by #CHAT tag', [
                    'conversation_id' => $conversation->id,
                ]);
            }
        }

        if (!$conversation) {
            $replyMessageId = $replyToMessage['message_id'] ?? null;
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
            $telegramService->sendMessage($chatId,
                "❌ Чат не найден.\nИспользуйте /chats чтобы посмотреть активные чаты."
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

        app(\App\Services\ChatService::class)->createTelegramDeliveryStatus(
            $conversation,
            $chatMessage,
            (string) $chatId,
            $message['message_id'] ?? null
        );

        return response()->json(['ok' => true]);
    }

    if ($text === '/start' || str_starts_with($text, '/connect')) {
        if (!$username) {
            $telegramService->sendMessage($chatId,
                "❌ У вас не установлен username в Telegram.\nУстановите username в настройках и попробуйте снова."
            );
            return response()->json(['ok' => true]);
        }

        $manager = DutyManager::where('telegram', '@' . $username)
            ->orWhere('telegram', $username)
            ->first();

        if (!$manager) {
            $telegramService->sendMessage($chatId,
                "❌ Менеджер @{$username} не найден в системе.\nПопросите администратора добавить ваш Telegram в профиль менеджера."
            );
            return response()->json(['ok' => true]);
        }

        $manager->update(['telegram_chat_id' => (string) $chatId]);
        $telegramService->sendMessage($chatId,
            "✅ Подключено!\n\n👤 {$manager->name}\n\nТеперь вы будете получать сообщения от клиентов.\nЧтобы ответить — просто сделайте reply на сообщение клиента."
        );
        return response()->json(['ok' => true]);
    }

    if ($text === '/status') {
        $manager = DutyManager::where('telegram_chat_id', (string) $chatId)->first();
        if (!$manager) {
            $telegramService->sendMessage($chatId, "❌ Вы не подключены. Используйте /connect");
            return response()->json(['ok' => true]);
        }

        $activeChats = ChatConversation::where('duty_manager_id', $manager->id)
            ->whereIn('status', ['active', 'waiting'])->count();
        $unread = ChatConversation::where('duty_manager_id', $manager->id)
            ->where('unread_count', '>', 0)->count();

        $telegramService->sendMessage($chatId,
            "📊 Статус\n\n👤 {$manager->name}\n💬 Активных чатов: {$activeChats}\n🔔 Непрочитанных: {$unread}\n\n✅ Уведомления включены"
        );
        return response()->json(['ok' => true]);
    }

    if ($text === '/chats') {
        $manager = DutyManager::where('telegram_chat_id', (string) $chatId)->first();
        if (!$manager) {
            $telegramService->sendMessage($chatId, "❌ Вы не подключены. Используйте /connect");
            return response()->json(['ok' => true]);
        }

        $chats = ChatConversation::whereIn('status', ['active', 'waiting'])
            ->where(function ($q) use ($manager) {
                $q->where('duty_manager_id', $manager->id)->orWhereNull('duty_manager_id');
            })
            ->orderByDesc('last_message_at')->limit(10)->get();

        if ($chats->isEmpty()) {
            $telegramService->sendMessage($chatId, "📭 Нет активных чатов");
            return response()->json(['ok' => true]);
        }

        $chatText = "💬 <b>Активные чаты:</b>\n\n";
        foreach ($chats as $index => $chat) {
            $name = $chat->visitor_name ?: 'Гость';
            $unreadMark = $chat->unread_count > 0 ? " 🔴" : "";
            $product = $chat->product_name ? "\n   📦 " . mb_substr($chat->product_name, 0, 40) : "";
            $chatText .= ($index + 1) . ". {$name}{$unreadMark}\n   📱 " . ($chat->visitor_phone ?: '—') . "{$product}\n\n";
        }
        $chatText .= "💡 Чтобы ответить - сделайте Reply на сообщение клиента";
        $telegramService->sendMessage($chatId, $chatText);
        return response()->json(['ok' => true]);
    }

    if ($text === '/disconnect') {
        $manager = DutyManager::where('telegram_chat_id', (string) $chatId)->first();
        if ($manager) {
            $manager->update(['telegram_chat_id' => null]);
        }
        $telegramService->sendMessage($chatId, "✅ Уведомления отключены.\n\n/connect — подключить снова");
        return response()->json(['ok' => true]);
    }

    $telegramService->sendMessage($chatId,
        "👋 Привет!\n\nДоступные команды:\n/connect — подключить уведомления\n/chats — активные чаты\n/status — статус подключения\n/disconnect — отключить\n\n💡 Чтобы ответить клиенту - просто сделайте Reply на его сообщение"
    );

    return response()->json(['ok' => true]);
})->name('telegram.webhook.fixed');

// --- Вебхук для бота публикаций (@post_woodstream_bot) ---
Route::post('/api/telegram/post-webhook', function (\Illuminate\Http\Request $request) {
    $data = $request->all();

    Log::info('Telegram post-webhook received', [
        'has_channel_post' => isset($data['channel_post']),
        'has_edited_channel_post' => isset($data['edited_channel_post']),
        'has_message' => isset($data['message']),
    ]);

    // --- Обработка сообщений боту (пересылки, команды) ---
    if (isset($data['message'])) {
        $msg = $data['message'];
        $text = trim($msg['text'] ?? $msg['caption'] ?? '');
        $chatId = $msg['chat']['id'] ?? null;
        $postBotToken = (new \App\Services\TelegramPostService())->getBotToken();

        // ── Команда СООБЩЕСТВО / /wall ──
        $isWallCommand = preg_match('/^(СООБЩЕСТВО|\/wall)$/iu', $text);

        if ($isWallCommand) {
            try {
                $forwardedMessageId = $msg['reply_to_message']['forward_from_message_id'] ?? null;
                $replyMessageId = $msg['reply_to_message']['message_id'] ?? null;

                $blog = null;
                if ($forwardedMessageId) {
                    $blog = \App\Models\Blog::where('telegram_message_id', $forwardedMessageId)->first();
                }
                if (!$blog && $replyMessageId) {
                    $blog = \App\Models\Blog::where('telegram_message_id', $replyMessageId)->first();
                }

                if (!$blog && $chatId) {
                    Http::post(tg_api_base() . "/bot{$postBotToken}/sendMessage", [
                        'chat_id' => $chatId,
                        'text' => "❌ Пост не найден в базе.\nСделайте reply на пост из канала и напишите СООБЩЕСТВО",
                        'reply_to_message_id' => $msg['message_id'],
                    ]);
                    return response()->json(['ok' => true]);
                }

                if ($blog) {
                    $vkService = new \App\Services\VkPostingService();
                    $postId = $vkService->postToWall($blog);

                    if ($chatId) {
                        $responseText = $postId
                            ? "✅ Опубликовано на стену сообщества VK (post_id: {$postId})"
                            : "❌ Не удалось опубликовать на стену VK. Проверьте логи.";
                        Http::post(tg_api_base() . "/bot{$postBotToken}/sendMessage", [
                            'chat_id' => $chatId,
                            'text' => $responseText,
                            'reply_to_message_id' => $msg['message_id'],
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::error('[VK wall command] Ошибка: ' . $e->getMessage(), [
                    'trace' => $e->getTraceAsString(),
                ]);
            }
            return response()->json(['ok' => true]);
        }

        // ── Пересланный пост из канала → импорт + публикация в VK ──
        $forwardFromChat = $msg['forward_from_chat'] ?? null;
        $forwardMsgId = $msg['forward_from_message_id'] ?? null;

        if ($forwardFromChat && $forwardMsgId && ($forwardFromChat['type'] ?? '') === 'channel') {
            try {
                if (!tg_public_blog_import_enabled()) {
                    Log::warning('[Forward import] Telegram -> public blog import blocked', [
                        'forward_message_id' => $forwardMsgId,
                        'forward_channel_id' => $forwardFromChat['id'] ?? null,
                    ]);

                    if ($chatId) {
                        Http::post(tg_api_base() . "/bot{$postBotToken}/sendMessage", [
                            'chat_id' => $chatId,
                            'text' => "⛔ Импорт постов из Telegram в публичный блог отключён.",
                            'reply_to_message_id' => $msg['message_id'],
                        ]);
                    }

                    return response()->json(['ok' => true, 'blocked' => true]);
                }

                $postService = new \App\Services\TelegramPostService();
                $channelId = $forwardFromChat['id'];

                // Фильтр товарных постов отключён по требованию — переносим всё.

                // Проверяем нет ли уже в БД
                $existing = \App\Models\Blog::where('telegram_message_id', $forwardMsgId)->first();
                if ($existing) {
                    // Если текст/заголовок пустые — обновляем из пересланного сообщения
                    $isAutoTitle = preg_match('/^(Фото|Видео|Запись) от \d{2}\.\d{2}\.\d{4}$/', $existing->name);
                    $hasEmptyText = empty(trim(strip_tags($existing->getAttributes()['text'] ?? '')));

                    if (($isAutoTitle || $hasEmptyText) && !empty($text)) {
                        $entities = $msg['entities'] ?? $msg['caption_entities'] ?? [];
                        $newTitle = $postService->extractTitle($text);
                        $newHtml  = $postService->parseContent($text, $entities);
                        $newTags  = $postService->extractHashtags($text, $entities);

                        $updateData = ['name' => $newTitle, 'text' => $newHtml];
                        if (!empty($newTags)) {
                            $updateData['tags'] = $newTags;
                        }
                        $updateData['slug'] = $postService->generateUniqueSlug($newTitle);
                        $existing->update($updateData);

                        Log::info('[Forward] Обновлён существующий пост из пересланного сообщения', [
                            'blog_id' => $existing->id,
                            'new_title' => $newTitle,
                        ]);
                    }

                    // Скачиваем фото из пересылки, если у записи нет изображения
                    if (empty($existing->getAttributes()['image']) && isset($msg['photo'])) {
                        $imgPath = $postService->downloadPhoto($msg['photo'], $channelId, $forwardMsgId);
                        if ($imgPath) {
                            $existing->update(['image' => $imgPath]);
                        }
                    }

                    // Скачиваем видео из пересылки, если у записи нет видео
                    $existingVideo = $existing->getAttributes()['video_path'] ?? null;
                    if (empty($existingVideo)) {
                        $videoData = $msg['video'] ?? $msg['animation'] ?? $msg['video_note'] ?? null;
                        if (!$videoData && isset($msg['document']) && str_starts_with($msg['document']['mime_type'] ?? '', 'video/')) {
                            $videoData = $msg['document'];
                        }
                        if ($videoData) {
                            $videoPath = $postService->downloadVideo($videoData, $channelId, $forwardMsgId);
                            if ($videoPath) {
                                $existing->update(['video_path' => $videoPath]);
                                $existingVideo = $videoPath;
                            }
                        }
                    }

                    $existing->refresh();

                    $vkService = new \App\Services\VkPostingService();
                    $result = [];

                    if (!$existing->vk_channel_post_id) {
                        $videoPath = $existing->getAttributes()['video_path'] ?? null;
                        $postId = $vkService->postToChannel($existing, $videoPath);
                        $result[] = $postId ? "✅ Канал VK: post_id {$postId}" : "❌ Канал VK: ошибка";
                    } else {
                        $result[] = "ℹ️ Уже в канале VK";
                    }

                    if ($chatId) {
                        Http::post(tg_api_base() . "/bot{$postBotToken}/sendMessage", [
                            'chat_id' => $chatId,
                            'text' => "📋 Пост в базе (id: {$existing->id})\n" . implode("\n", $result),
                            'reply_to_message_id' => $msg['message_id'],
                        ]);
                    }
                    return response()->json(['ok' => true]);
                }

                // Создаём как channel_post — подставляем нужные поля
                $fakePost = $msg;
                $fakePost['message_id'] = $forwardMsgId;
                $fakePost['chat'] = ['id' => $channelId, 'type' => 'channel'];

                $blog = $postService->handleChannelPost($fakePost);

                if ($blog && $chatId) {
                    $statusParts = ["✅ Импортировано: {$blog->name} (id: {$blog->id})"];
                    if ($blog->vk_channel_post_id) {
                        $statusParts[] = "✅ Канал VK: post_id {$blog->vk_channel_post_id}";
                    } else {
                        $statusParts[] = "⚠️ Канал VK: не опубликовано (см. логи)";
                    }
                    Http::post(tg_api_base() . "/bot{$postBotToken}/sendMessage", [
                        'chat_id' => $chatId,
                        'text' => implode("\n", $statusParts),
                        'reply_to_message_id' => $msg['message_id'],
                    ]);
                } elseif ($chatId) {
                    Http::post(tg_api_base() . "/bot{$postBotToken}/sendMessage", [
                        'chat_id' => $chatId,
                        'text' => "❌ Не удалось импортировать пост. Проверьте логи.",
                        'reply_to_message_id' => $msg['message_id'],
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('[Forward import] Ошибка: ' . $e->getMessage(), [
                    'trace' => $e->getTraceAsString(),
                ]);
                if ($chatId) {
                    Http::post(tg_api_base() . "/bot{$postBotToken}/sendMessage", [
                        'chat_id' => $chatId,
                        'text' => "❌ Ошибка: " . mb_substr($e->getMessage(), 0, 200),
                    ]);
                }
            }
            return response()->json(['ok' => true]);
        }
    }

    if (isset($data['channel_post'])) {
        $channelPost = $data['channel_post'];
        $channelUsername = env('TGVK_CHANNEL', env('TG_QUEUE_CHANNEL', 'woodstream'));

        // 1. Сохраняем в локальную очередь для ручной публикации в VK через браузер
        try {
            $queueService    = new \App\Services\TgQueueService();
            // Сохраняем только текст+метаданные — фото скачивает браузер напрямую с t.me CDN
            $queueService->addFromChannelPostTextOnly($channelPost, $channelUsername);
            Log::info('[TgQueue] channel_post сохранён в очередь', [
                'message_id' => $channelPost['message_id'] ?? null,
            ]);
        } catch (\Exception $e) {
            Log::error('[TgQueue] Ошибка сохранения в очередь: ' . $e->getMessage());
        }

        // 1b. Сохраняем в реестр TG -> VK для автоматической публикации
        try {
            app(\App\Services\TelegramVkPublicationService::class)
                ->ingestFromChannelPost($channelPost, $channelUsername, 'webhook');
            Log::info('[TGVK] channel_post сохранён в реестр TG -> VK', [
                'message_id' => $channelPost['message_id'] ?? null,
                'media_group_id' => $channelPost['media_group_id'] ?? null,
            ]);
        } catch (\Exception $e) {
            Log::error('[TGVK] Ошибка сохранения в реестр TG -> VK: ' . $e->getMessage());
        }

        // 2. Старая логика VK-only остаётся без изменений
        try {
            $postService = new \App\Services\TelegramPostService();
            $postService->handleChannelPostVkOnly($channelPost);
        } catch (\Exception $e) {
            Log::error('TelegramPostService channel_post error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
        }
        return response()->json(['ok' => true]);
    }

    if (isset($data['edited_channel_post'])) {
        // Редактирование постов в режиме VK-only игнорируем (блога нет)
        Log::info('TelegramPostService: edited_channel_post ignored (VK-only mode)');
        return response()->json(['ok' => true]);
    }

    return response()->json(['ok' => true]);
})->name('telegram.post.webhook');

// --- Внутренний эндпоинт: отложенный VK кросспост для медиа-групп ---
Route::get('/api/internal/crosspost-mg/{blogId}/{secret}', function (int $blogId, string $secret) {
    $expectedSecret = md5(
        (\App\Models\Blog::find($blogId)?->telegram_media_group_id ?? '') . env('APP_KEY', 'woodstream')
    );

    if (!hash_equals($expectedSecret, $secret)) {
        return response()->json(['error' => 'forbidden'], 403);
    }

    $blog = \App\Models\Blog::find($blogId);
    if (!$blog) {
        return response()->json(['status' => 'not_found']);
    }

    if ($blog->vk_channel_post_id) {
        Log::info('[MediaGroup] Already crossposted', ['blog_id' => $blogId]);
        return response()->json(['status' => 'already_done']);
    }

    $text = strip_tags($blog->getAttributes()['text'] ?? '');
    if (empty(trim($text))) {
        Log::info('[MediaGroup] No text — skipping VK crosspost', ['blog_id' => $blogId]);
        return response()->json(['status' => 'no_text']);
    }

    $videoPath = $blog->getAttributes()['video_path'] ?? null;

    Log::info('[MediaGroup] Delayed crosspost starting', [
        'blog_id'    => $blogId,
        'video_path' => $videoPath,
        'image'      => $blog->getAttributes()['image'] ?? null,
        'text_len'   => strlen($blog->getAttributes()['text'] ?? ''),
    ]);

        try {
            $vkService = new \App\Services\VkPostingService();
            $postId = $vkService->postToChannel($blog, $videoPath);
            
            $waService = new \App\Services\WhatsappPostingService();
            if ($waService->isConfigured()) {
                $tgService = new \App\Services\TelegramPostService();
                $title = html_entity_decode(strip_tags($blog->name), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $text = $tgService->formatTextForWhatsapp($blog->getAttributes()['text'] ?? '');
                $isAutoTitle = (bool) preg_match('/^(Фото|Видео|Запись) от \d{2}\.\d{2}\.\d{4}$/u', $title);
                $msg = $isAutoTitle ? $text : "*{$title}*\n\n{$text}";
                
                $imagePaths = [];
                if ($blog->image) $imagePaths[] = $blog->image;
                
                // Извлекаем картинки из HTML если это медиагруппа
                if (preg_match_all('/<img[^>]+src=["\']([^"\']+)["\']/', $blog->getAttributes()['text'] ?? '', $imgMatches)) {
                    foreach ($imgMatches[1] as $imgUrl) {
                        $path = preg_replace('#^https?://[^/]+/#', '', $imgUrl);
                        if (!in_array($path, $imagePaths)) $imagePaths[] = $path;
                    }
                }

                $videoPaths = $videoPath ? array_filter(array_map('trim', explode(',', $videoPath))) : [];
                
                // Создаем коллаж если фото несколько
                if (count($imagePaths) > 1) {
                    $collage = $tgService->createCollage($imagePaths);
                    if ($collage) {
                        $imagePaths = [$collage];
                    }
                }

                $waService->postToGroup($msg, $imagePaths, $videoPaths);
            }
            
            return response()->json(['status' => 'ok', 'vk_post_id' => $postId]);
        } catch (\Throwable $e) {
        Log::error('[MediaGroup] Crosspost error: ' . $e->getMessage());
        return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
    }
});

// --- Внутренний эндпоинт: отложенный VK-only пост для медиа-групп (без Blog) ---
// Скачивает ВСЕ фото и видео из кешированной media group и постит в VK целиком.
Route::get('/api/internal/vkonly-mg/{mediaGroupId}/{secret}', function (string $mediaGroupId, string $secret) {
    @set_time_limit(300);

    $expectedSecret = md5($mediaGroupId . env('APP_KEY', 'woodstream'));

    if (!hash_equals($expectedSecret, $secret)) {
        return response()->json(['error' => 'forbidden'], 403);
    }

    $cacheKey     = "tg_mg_vkonly_{$mediaGroupId}";
    $lastSeenKey  = "tg_mg_vkonly_{$mediaGroupId}_last_seen";
    $doneCacheKey = "tg_mg_vkonly_{$mediaGroupId}_done";
    $runLockKey   = "tg_mg_vkonly_{$mediaGroupId}_runlock";

    // Атомарный лок: один активный обработчик на группу. Конкуренты сразу уходят.
    $runLock = \Illuminate\Support\Facades\Cache::lock($runLockKey, 300);
    if (!$runLock->get()) {
        Log::info('[VkOnly-MG] Another worker is active, exiting', ['media_group_id' => $mediaGroupId]);
        return response()->json(['status' => 'busy']);
    }

    try {
        // Идемпотентность: если уже опубликовано — выходим.
        if (\Illuminate\Support\Facades\Cache::get($doneCacheKey)) {
            Log::info('[VkOnly-MG] Already processed, skipping', ['media_group_id' => $mediaGroupId]);
            return response()->json(['status' => 'already_done']);
        }

        // Дебаунс: ждём пока замолкнет приход новых фото альбома.
        // Telegram иногда растягивает media_group на несколько секунд, особенно
        // после ретраев. Цикл: проверяем last_seen каждые 2 сек; если тишина
        // 5 сек — обрабатываем. Жёсткий потолок — 30 сек.
        $quietThresholdSec = 5;
        $maxWaitSec        = 30;
        $waited            = 0;
        while ($waited < $maxWaitSec) {
            $lastSeen = \Illuminate\Support\Facades\Cache::get($lastSeenKey, 0);
            $elapsed  = microtime(true) - (float) $lastSeen;
            if ($elapsed >= $quietThresholdSec) break;
            sleep(2);
            $waited += 2;
        }

        $groupData = \Illuminate\Support\Facades\Cache::get($cacheKey, []);
        if (empty($groupData)) {
            Log::info('[VkOnly-MG] Нет данных в кеше', ['media_group_id' => $mediaGroupId]);
            return response()->json(['status' => 'no_cache']);
        }

        // Ставим done-флаг ДО тяжёлых операций, чтобы конкуренты точно не дублировали.
        \Illuminate\Support\Facades\Cache::put($doneCacheKey, true, now()->addMinutes(60));
        Log::info('[VkOnly-MG] Начинаю обработку группы', [
            'media_group_id'  => $mediaGroupId,
            'posts_collected' => count($groupData),
            'waited_sec'      => $waited,
        ]);

    $postService = new \App\Services\TelegramPostService();
    $vkService   = new \App\Services\VkPostingService();

    // Берём первое сообщение с текстом как основу (если текст есть)
    $mainPost = null;
    foreach ($groupData as $p) {
        if (!empty(trim($p['text'] ?? $p['caption'] ?? ''))) {
            $mainPost = $p;
            break;
        }
    }
    if (!$mainPost) {
        $mainPost = $groupData[0];
    }

    $text      = $mainPost['text'] ?? $mainPost['caption'] ?? '';
    $entities  = $mainPost['entities'] ?? $mainPost['caption_entities'] ?? [];
    $channelId = $mainPost['chat']['id'] ?? 0;
    $hasText   = !empty(trim($text));

    $mediaLabel  = 'Запись';
    $title       = $hasText ? $postService->extractTitle($text) : "{$mediaLabel} от " . now()->format('d.m.Y');
    $htmlContent = $hasText ? $postService->parseContent($text, $entities) : '';
    $tags        = $hasText ? $postService->extractHashtags($text, $entities) : '';

    // Скачиваем ВСЕ фото из группы
    $imagePaths = [];
    foreach ($groupData as $p) {
        if (isset($p['photo'])) {
            $msgId = $p['message_id'] ?? 0;
            $path  = $postService->downloadPhoto($p['photo'], $channelId, $msgId);
            if ($path) $imagePaths[] = $path;
        }
    }

    // Скачиваем ВСЕ видео из группы
    $videoPaths = [];
    foreach ($groupData as $p) {
        $hasVideo = isset($p['video']) || isset($p['animation']) || isset($p['video_note']);
        $hasDoc   = isset($p['document']) && str_starts_with($p['document']['mime_type'] ?? '', 'video/');
        if ($hasVideo) {
            $vd = $p['video'] ?? $p['animation'] ?? $p['video_note'] ?? null;
            if ($vd) {
                $vPath = $postService->downloadVideo($vd, $channelId, $p['message_id'] ?? 0);
                if ($vPath) $videoPaths[] = $vPath;
            }
        } elseif ($hasDoc) {
            $vPath = $postService->downloadVideo($p['document'], $channelId, $p['message_id'] ?? 0);
            if ($vPath) $videoPaths[] = $vPath;
        }
    }

    Log::info('[VkOnly-MG] Собрано медиа из группы', [
        'media_group_id' => $mediaGroupId,
        'posts_in_group' => count($groupData),
        'photos'         => count($imagePaths),
        'videos'         => count($videoPaths),
        'has_text'       => $hasText,
    ]);

    $vkPostId = null;
    $waPosted = false;
    $collageForCleanup = null;

    try {
        // VK posting (optional — skip if not configured)
        if ($vkService->isConfigured()) {
            try {
                $vkPostId = $vkService->postRawToChannel($title, $htmlContent, $imagePaths, $videoPaths, $tags);
                Log::info('[VkOnly-MG] Опубликовано в VK', [
                    'media_group_id' => $mediaGroupId,
                    'vk_post_id'     => $vkPostId,
                ]);
            } catch (\Throwable $vkErr) {
                Log::error('[VkOnly-MG] VK posting error: ' . $vkErr->getMessage());
            }
        }

        // WhatsApp posting (always, if configured)
        $waService = new \App\Services\WhatsappPostingService();
        if ($waService->isConfigured()) {
            $waText     = $postService->formatTextForWhatsapp($hasText ? $text : '');
            $cleanTitle = html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $isAutoTitle = (bool) preg_match('/^(Фото|Видео|Запись) от \d{2}\.\d{2}\.\d{4}$/u', $cleanTitle);
            $msg = $isAutoTitle ? $waText : "*{$cleanTitle}*\n\n{$waText}";

            $waImages = $imagePaths;
            if (count($waImages) > 1) {
                $collage = $postService->createCollage($waImages);
                if ($collage) {
                    $collageForCleanup = $collage;
                    $waImages = [$collage];
                }
            }

            $waService->postToGroup($msg, $waImages, $videoPaths);
            $waPosted = true;
            Log::info('[VkOnly-MG] Отправлено в WhatsApp', ['media_group_id' => $mediaGroupId]);
        }

        $resp = ['status' => 'ok', 'vk_post_id' => $vkPostId, 'wa_posted' => $waPosted];
    } catch (\Throwable $e) {
        Log::error('[VkOnly-MG] Ошибка: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
        $resp = ['status' => 'error', 'message' => $e->getMessage()];
    } finally {
        foreach ($imagePaths ?? [] as $ip) {
            if ($ip && file_exists(public_path($ip))) @unlink(public_path($ip));
        }
        foreach ($videoPaths ?? [] as $vp) {
            if ($vp && file_exists(public_path($vp))) @unlink(public_path($vp));
        }
        if (!empty($collageForCleanup) && file_exists(public_path($collageForCleanup))) {
            @unlink(public_path($collageForCleanup));
        }
    }
    return response()->json($resp ?? ['status' => 'ok']);
    } finally {
        // Всегда освобождаем внешний run-lock (см. начало обработчика).
        try { $runLock->release(); } catch (\Throwable $e) {}
    }
});

// --- Внутренний эндпоинт: одиночный пост (без media_group) → WA ---
Route::get('/api/internal/vkonly-single/{channelId}/{messageId}/{secret}', function (int $channelId, int $messageId, string $secret) {
    @set_time_limit(240);

    $expectedSecret = md5("single_{$channelId}_{$messageId}_" . env('APP_KEY', 'woodstream'));
    if (!hash_equals($expectedSecret, $secret)) {
        return response()->json(['error' => 'forbidden'], 403);
    }

    $postCacheKey = "tg_single_post_{$channelId}_{$messageId}";
    $doneKey      = "tg_single_done_{$channelId}_{$messageId}";
    $runLockKey   = "tg_single_runlock_{$channelId}_{$messageId}";

    $runLock = \Illuminate\Support\Facades\Cache::lock($runLockKey, 240);
    if (!$runLock->get()) {
        return response()->json(['status' => 'busy']);
    }

    $imagePaths = [];
    $videoPaths = [];
    try {
        if (\Illuminate\Support\Facades\Cache::get($doneKey)) {
            return response()->json(['status' => 'already_done']);
        }

        $post = \Illuminate\Support\Facades\Cache::get($postCacheKey);
        if (!$post) {
            Log::info('[VkOnly-Single] Нет поста в кеше', compact('channelId', 'messageId'));
            return response()->json(['status' => 'no_cache']);
        }

        \Illuminate\Support\Facades\Cache::put($doneKey, true, now()->addMinutes(30));

        $postService = new \App\Services\TelegramPostService();
        $waService   = new \App\Services\WhatsappPostingService();
        if (!$waService->isConfigured()) {
            return response()->json(['status' => 'wa_not_configured']);
        }

        if (isset($post['photo'])) {
            $p = $postService->downloadPhoto($post['photo'], $channelId, $messageId);
            if ($p) $imagePaths[] = $p;
        }
        if (isset($post['video'])) {
            $v = $postService->downloadVideo($post['video'], $channelId, $messageId);
            if ($v) $videoPaths[] = $v;
        } elseif (isset($post['animation'])) {
            $v = $postService->downloadVideo($post['animation'], $channelId, $messageId);
            if ($v) $videoPaths[] = $v;
        } elseif (isset($post['document']) && str_starts_with($post['document']['mime_type'] ?? '', 'video/')) {
            $v = $postService->downloadVideo($post['document'], $channelId, $messageId);
            if ($v) $videoPaths[] = $v;
        }

        $rawText = $post['caption'] ?? $post['text'] ?? '';
        $waText  = $postService->formatTextForWhatsapp($rawText);

        Log::info('[VkOnly-Single] Готов к отправке', [
            'channel_id' => $channelId,
            'message_id' => $messageId,
            'photos'     => count($imagePaths),
            'videos'     => count($videoPaths),
            'has_text'   => !empty(trim($waText)),
        ]);

        if (empty($imagePaths) && empty($videoPaths) && empty(trim($waText))) {
            return response()->json(['status' => 'nothing_to_post']);
        }

        $waService->postToGroup($waText, $imagePaths, $videoPaths);
        Log::info('[VkOnly-Single] Отправлено в WhatsApp', compact('channelId', 'messageId'));

        return response()->json(['status' => 'ok']);
    } catch (\Throwable $e) {
        Log::error('[VkOnly-Single] Ошибка: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
        return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
    } finally {
        foreach ($imagePaths as $ip) {
            if ($ip && file_exists(public_path($ip))) @unlink(public_path($ip));
        }
        foreach ($videoPaths as $vp) {
            if ($vp && file_exists(public_path($vp))) @unlink(public_path($vp));
        }
        try { $runLock->release(); } catch (\Throwable $e) {}
    }
});

// --- Ручной импорт поста из Telegram → WhatsApp (через веб, не CLI) ---
// Доступен только локально, чтобы не экспонировать административный импорт наружу.
if (app()->environment('local')) {
Route::get('/api/admin/wa-import-tg', function (\Illuminate\Http\Request $request) {
    $secret = md5('wa_import_' . env('APP_KEY', 'woodstream'));
    if ($request->input('secret') !== $secret) {
        return response()->json(['error' => 'forbidden'], 403);
    }

    $url = $request->input('url');
    if (!$url) {
        return response()->json(['error' => 'url required'], 400);
    }

    if (preg_match('/t\.me\/c\/(\d+)\/(\d+)/', $url, $m)) {
        $channel   = '-100' . $m[1];
        $messageId = (int) $m[2];
    } elseif (preg_match('/t\.me\/([^\/]+)\/(\d+)/', $url, $m)) {
        $channel   = '@' . $m[1];
        $messageId = (int) $m[2];
    } else {
        return response()->json(['error' => 'invalid url format'], 400);
    }

    $tgService = new \App\Services\TelegramPostService();
    $waService = new \App\Services\WhatsappPostingService();
    $botToken  = $tgService->getBotToken();
    $notifyChat = env('TELEGRAM_NOTIFICATION_CHAT_ID');

    if (!$waService->isConfigured()) {
        return response()->json(['error' => 'WhatsApp not configured'], 500);
    }
    if (!$notifyChat) {
        return response()->json(['error' => 'TELEGRAM_NOTIFICATION_CHAT_ID not set'], 500);
    }

    // Получаем chat_id канала
    $chatResp = Http::timeout(15)->get(tg_api_base() . "/bot{$botToken}/getChat", [
        'chat_id' => $channel,
    ]);
    if (!$chatResp->json('ok')) {
        return response()->json(['error' => 'getChat failed', 'detail' => $chatResp->json()], 500);
    }
    $channelChatId = $chatResp->json('result.id');

    // Пересылаем целевое сообщение чтобы получить его данные
    $fwdResp = Http::timeout(30)->post(tg_api_base() . "/bot{$botToken}/forwardMessage", [
        'chat_id'      => $notifyChat,
        'from_chat_id' => $channelChatId,
        'message_id'   => $messageId,
    ]);
    if (!$fwdResp->json('ok')) {
        return response()->json(['error' => 'forwardMessage failed', 'detail' => $fwdResp->json()], 500);
    }

    $fwdMsg       = $fwdResp->json('result');
    $fwdMsgId     = $fwdMsg['message_id'];
    $mediaGroupId = $fwdMsg['media_group_id'] ?? null;
    $rawText      = $fwdMsg['caption'] ?? $fwdMsg['text'] ?? '';
    $allMessages  = [$fwdMsg];
    $forwardedIds = [$fwdMsgId];

    // Для альбома: собираем все фото из медиагруппы
    if ($mediaGroupId) {
        for ($offset = 1; $offset <= 15; $offset++) {
            foreach ([$messageId - $offset, $messageId + $offset] as $candidateId) {
                if ($candidateId <= 0) continue;
                $r = Http::timeout(15)->post(tg_api_base() . "/bot{$botToken}/forwardMessage", [
                    'chat_id'      => $notifyChat,
                    'from_chat_id' => $channelChatId,
                    'message_id'   => $candidateId,
                ]);
                if (!$r->json('ok')) continue;
                $msg = $r->json('result');
                $forwardedIds[] = $msg['message_id'];
                if (($msg['media_group_id'] ?? null) === $mediaGroupId) {
                    $allMessages[] = $msg;
                    if (empty($rawText)) {
                        $rawText = $msg['caption'] ?? $msg['text'] ?? '';
                    }
                } else {
                    // Вышли за пределы альбома
                    Http::timeout(10)->post(tg_api_base() . "/bot{$botToken}/deleteMessage", [
                        'chat_id' => $notifyChat, 'message_id' => $msg['message_id'],
                    ]);
                    break;
                }
            }
        }
    }

    // Удаляем все пересланные сообщения из чата
    foreach ($forwardedIds as $id) {
        Http::timeout(10)->post(tg_api_base() . "/bot{$botToken}/deleteMessage", [
            'chat_id' => $notifyChat, 'message_id' => $id,
        ]);
    }

    // Скачиваем медиа
    $imagePaths = [];
    $videoPaths = [];
    foreach ($allMessages as $msg) {
        if (isset($msg['photo'])) {
            $path = $tgService->downloadPhoto($msg['photo'], $channelChatId, $msg['message_id'] ?? $messageId);
            if ($path) $imagePaths[] = $path;
        }
        if (isset($msg['video'])) {
            $path = $tgService->downloadVideo($msg['video'], $channelChatId, $msg['message_id'] ?? $messageId);
            if ($path) $videoPaths[] = $path;
        }
    }

    // Fallback: если по forwardMessage получили только 1 фото, пробуем добрать
    // полный набор изображений с публичной страницы t.me/s/<channel>/<message_id>.
    if (count($imagePaths) <= 1 && str_starts_with($channel, '@')) {
        $publicData = $tgService->fetchPublicPostData($channel, $messageId);
        $publicImages = $tgService->downloadExternalImages($publicData['image_urls'] ?? [], $messageId);

        if (count($publicImages) > count($imagePaths)) {
            foreach ($imagePaths as $img) {
                if ($img && file_exists(public_path($img))) {
                    @unlink(public_path($img));
                }
            }
            $imagePaths = $publicImages;
        }

        if (empty(trim($rawText)) && !empty($publicData['text_plain'])) {
            $rawText = $publicData['text_plain'];
        }
    }

    // Коллаж если фото несколько
    $collageForCleanup = null;
    if (count($imagePaths) > 1) {
        $collage = $tgService->createCollage($imagePaths);
        if ($collage) {
            $collageForCleanup = $collage;
            $imagePaths = [$collage];
        }
    }

    $waText  = $tgService->formatTextForWhatsapp($rawText);
    $results = $waService->postToGroup($waText, $imagePaths, $videoPaths);

    // Чистим временные файлы
    foreach (array_merge($imagePaths, $videoPaths) as $f) {
        if ($f && $f !== $collageForCleanup && file_exists(public_path($f))) @unlink(public_path($f));
    }
    if ($collageForCleanup && file_exists(public_path($collageForCleanup))) {
        @unlink(public_path($collageForCleanup));
    }

    Log::info('[wa-import-tg] Отправлено в WhatsApp', [
        'url' => $url, 'photos' => count($allMessages), 'results' => $results,
    ]);

    return response()->json([
        'status'  => 'ok',
        'photos'  => count($allMessages),
        'results' => $results,
    ]);
});
}

// --- Импорт поста: принимает готовые данные (текст + картинки) ---
Route::post('/api/telegram/import-post', function (\Illuminate\Http\Request $request) {
    if (!tg_public_blog_import_enabled()) {
        Log::warning('[telegram.import.post] Telegram -> public blog import blocked');
        return response()->json([
            'success' => false,
            'blocked' => true,
            'message' => 'Telegram import to public blog is disabled.',
        ], 410);
    }

    $title = $request->input('title', '');
    $content = $request->input('content', '');
    $tags = $request->input('tags', '');
    $telegramMessageId = $request->input('telegram_message_id');

    if (empty($title) && empty($content)) {
        return response()->json(['error' => 'title or content required'], 400);
    }

    if (empty($title)) {
        $title = mb_substr(strip_tags($content), 0, 100);
    }

    if ($telegramMessageId && \App\Models\Blog::where('telegram_message_id', $telegramMessageId)->exists()) {
        $existing = \App\Models\Blog::where('telegram_message_id', $telegramMessageId)->first();

        return response()->json([
            'success' => true,
            'already_exists' => true,
            'blog_id' => $existing->id,
            'title' => $existing->title,
            'slug' => $existing->slug,
            'url' => url('/blog/' . $existing->slug),
        ]);
    }

    try {
        $postService = new \App\Services\TelegramPostService();
        $slug = $postService->generateUniqueSlug($title);

        $mainImage = null;
        $extraImagesHtml = '';
        $savePath = 'images/uploads/blog';
        $fullDir = public_path($savePath);
        if (!\Illuminate\Support\Facades\File::isDirectory($fullDir)) {
            \Illuminate\Support\Facades\File::makeDirectory($fullDir, 0755, true);
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $idx => $file) {
                $ext = $file->getClientOriginalExtension() ?: 'jpg';
                $filename = 'tg_' . ($telegramMessageId ?? 'imp') . "_{$idx}_" . time() . ".{$ext}";
                $file->move($fullDir, $filename);
                $imgPath = "{$savePath}/{$filename}";

                if ($idx === 0) {
                    $mainImage = $imgPath;
                } else {
                    $extraImagesHtml .= '<img src="' . asset($imgPath) . '" alt="" style="max-width:100%;border-radius:8px;margin:16px 0;">';
                }
            }
        }

        $htmlContent = str_replace("\n", '<br>', e($content));
        $htmlContent = '<p>' . str_replace('<br><br>', '</p><p>', $htmlContent) . '</p>';
        if ($extraImagesHtml) {
            $htmlContent .= $extraImagesHtml;
        }

        $blog = \App\Models\Blog::create([
            'name' => $title,
            'slug' => $slug,
            'text' => $htmlContent,
            'image' => $mainImage,
            'tags' => $tags,
            'type' => 'article',
            'status' => 1,
            'order' => 0,
            'telegram_message_id' => $telegramMessageId,
            'telegram_channel_id' => 0,
        ]);

        return response()->json([
            'success' => true,
            'blog_id' => $blog->id,
            'title' => $blog->title,
            'slug' => $blog->slug,
            'url' => url('/blog/' . $blog->slug),
        ]);
    } catch (\Exception $e) {
        Log::error('Import post error: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
})->name('telegram.import.post');
