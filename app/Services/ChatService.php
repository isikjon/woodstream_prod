<?php

namespace App\Services;

use App\Models\ChatAttachment;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\DutyManager;
use App\Models\DutyManagerSchedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChatService
{
    public function __construct(
        protected TelegramService $telegramService
    ) {}

    public function findOrCreateConversation(string $sessionId, array $data = []): ChatConversation
    {
        $conversation = ChatConversation::where('session_id', $sessionId)
            ->whereIn('status', ['active', 'waiting'])
            ->orderByDesc('created_at')
            ->first();

        if ($conversation) {
            return $conversation;
        }

        return ChatConversation::create([
            'session_id' => $sessionId . '_' . time(),
            'visitor_name' => $data['name'] ?? null,
            'visitor_email' => $data['email'] ?? null,
            'visitor_phone' => $data['phone'] ?? null,
            'visitor_ip' => $data['ip'] ?? null,
            'visitor_user_agent' => $data['user_agent'] ?? null,
            'product_id' => $data['product_id'] ?? null,
            'product_name' => $data['product_name'] ?? null,
            'status' => 'waiting',
        ]);
    }

    public function sendVisitorMessage(ChatConversation $conversation, string $message, array $attachments = []): ChatMessage
    {
        $chatMessage = ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'visitor',
            'message' => $message,
        ]);

        foreach ($attachments as $attachment) {
            $this->processAttachment($chatMessage, $attachment);
        }

        $this->notifyManager($conversation, $chatMessage);

        return $chatMessage->load('attachments');
    }

    public function sendManagerMessage(ChatConversation $conversation, DutyManager $manager, string $message, array $attachments = []): ChatMessage
    {
        if (!$conversation->duty_manager_id) {
            $conversation->assignManager($manager);
        }

        $chatMessage = ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'manager',
            'manager_id' => $manager->id,
            'message' => $message,
        ]);

        foreach ($attachments as $attachment) {
            $this->processAttachment($chatMessage, $attachment);
        }

        return $chatMessage->load('attachments');
    }

    public function createTelegramDeliveryStatus(
        ChatConversation $conversation,
        ChatMessage $message,
        string $telegramChatId,
        ?int $replyToMessageId = null
    ): void {
        if (!$message->isFromManager()) {
            return;
        }

        $options = [];
        if ($replyToMessageId) {
            $options['reply_to_message_id'] = $replyToMessageId;
            $options['allow_sending_without_reply'] = true;
        }

        $statusMessageId = $this->telegramService->sendMessage(
            $telegramChatId,
            $this->buildTelegramStatusText($conversation, $message, false),
            'HTML',
            $options
        );

        if (!$statusMessageId || !is_numeric($statusMessageId)) {
            return;
        }

        $message->forceFill([
            'telegram_status_chat_id' => (string) $telegramChatId,
            'telegram_status_message_id' => (string) $statusMessageId,
        ])->save();
    }

    public function syncTelegramReadStatuses(iterable $messages): void
    {
        foreach ($messages as $message) {
            $this->syncTelegramReadStatus($message);
        }
    }

    public function syncTelegramReadStatus(ChatMessage $message): void
    {
        if (
            !$message->isFromManager()
            || !$message->is_read
            || empty($message->telegram_status_chat_id)
            || empty($message->telegram_status_message_id)
        ) {
            return;
        }

        $conversation = $message->relationLoaded('conversation')
            ? $message->conversation
            : $message->conversation()->first();

        if (!$conversation) {
            return;
        }

        $updated = $this->telegramService->editMessageText(
            $message->telegram_status_chat_id,
            $message->telegram_status_message_id,
            $this->buildTelegramStatusText($conversation, $message, true)
        );

        if (!$updated) {
            Log::warning('Chat telegram read status update failed', [
                'message_id' => $message->id,
                'conversation_id' => $conversation->id,
            ]);
        }
    }

    public function sendSystemMessage(ChatConversation $conversation, string $message): ChatMessage
    {
        return ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'system',
            'message' => $message,
            'is_read' => true,
        ]);
    }

    public function notifyManagerContactInfo(ChatConversation $conversation): void
    {
        $target = $conversation->manager ?? $this->getCurrentDutyManager();
        if (!$target || !$target->telegram_chat_id) {
            return;
        }

        $visitorName = trim((string) $conversation->visitor_name) ?: 'Гость';
        $visitorPhone = trim((string) $conversation->visitor_phone) ?: 'не указан';
        $visitorEmail = trim((string) $conversation->visitor_email);

        $text = "📝 <b>Клиент заполнил контакты</b>\n\n";
        $text .= "👤 {$visitorName}\n";
        $text .= "📞 {$visitorPhone}\n";

        if ($visitorEmail !== '') {
            $text .= "📧 {$visitorEmail}\n";
        }

        if ($conversation->product_name) {
            $text .= "📦 " . mb_substr($conversation->product_name, 0, 80) . "\n";
        }

        $text .= "\n<code>#CHAT{$conversation->id}</code>";

        try {
            $this->telegramService->sendMessage($target->telegram_chat_id, $text);
            Log::info('Chat contact info sent to manager', [
                'conversation_id' => $conversation->id,
                'manager_id' => $target->id,
            ]);
        } catch (\Throwable $e) {
            Log::error('Chat contact info Telegram error: ' . $e->getMessage());
        }
    }

    protected function processAttachment(ChatMessage $message, UploadedFile $file): ChatAttachment
    {
        $type = $this->determineFileType($file->getMimeType());
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('chat-attachments/' . date('Y/m'), $filename, 'public');

        $thumbnailPath = null;
        if ($type === 'image') {
            $thumbnailPath = $this->createThumbnail($file, $filename);
        }

        return ChatAttachment::create([
            'message_id' => $message->id,
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'type' => $type,
            'path' => $path,
            'thumbnail_path' => $thumbnailPath,
        ]);
    }

    protected function determineFileType(string $mimeType): string
    {
        if (str_starts_with($mimeType, 'image/')) {
            return 'image';
        }
        if (str_starts_with($mimeType, 'video/')) {
            return 'video';
        }
        return 'document';
    }

    protected function createThumbnail(UploadedFile $file, string $filename): ?string
    {
        try {
            $thumbnailPath = 'chat-attachments/' . date('Y/m') . '/thumbs/' . $filename;

            $image = imagecreatefromstring(file_get_contents($file->getRealPath()));
            if (!$image) {
                return null;
            }

            $width = imagesx($image);
            $height = imagesy($image);
            $thumbWidth = 200;
            $thumbHeight = (int) ($height * ($thumbWidth / $width));

            $thumb = imagecreatetruecolor($thumbWidth, $thumbHeight);
            imagecopyresampled($thumb, $image, 0, 0, 0, 0, $thumbWidth, $thumbHeight, $width, $height);

            ob_start();
            imagejpeg($thumb, null, 80);
            $thumbnailContent = ob_get_clean();

            Storage::disk('public')->put($thumbnailPath, $thumbnailContent);

            imagedestroy($image);
            imagedestroy($thumb);

            return $thumbnailPath;
        } catch (\Exception $e) {
            return null;
        }
    }

    public function getCurrentDutyManager(): ?DutyManager
    {
        $schedule = DutyManagerSchedule::where('duty_date', now()->toDateString())
            ->where('is_current', true)
            ->with('dutyManager')
            ->first();

        return $schedule?->dutyManager;
    }

    protected function notifyManager(ChatConversation $conversation, ChatMessage $message): void
    {
        // Если менеджер ещё не назначен — назначаем текущего дежурного
        if (!$conversation->duty_manager_id) {
            $duty = $this->getCurrentDutyManager();
            if ($duty) {
                $conversation->assignManager($duty);
                $conversation->refresh();
                Log::info('Chat: auto-assigned duty manager on first message', [
                    'conversation_id' => $conversation->id,
                    'manager_id'      => $duty->id,
                    'manager_name'    => $duty->name,
                ]);
            }
        }

        // Уведомляем только назначенного дежурного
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
            return; // уведомили дежурного — больше никому не шлём
        }

        // Крайний fallback: дежурного нет или нет Telegram — шлём всем активным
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

    public function getConversationStats(): array
    {
        $today = now()->toDateString();
        $weekAgo = now()->subWeek()->toDateString();

        return [
            'total_today' => ChatConversation::whereDate('created_at', $today)->count(),
            'active' => ChatConversation::active()->count(),
            'waiting' => ChatConversation::waiting()->count(),
            'unread' => ChatConversation::unread()->count(),
            'total_week' => ChatConversation::whereDate('created_at', '>=', $weekAgo)->count(),
            'closed_week' => ChatConversation::closed()->whereDate('closed_at', '>=', $weekAgo)->count(),
        ];
    }

    public function getManagerStats(DutyManager $manager): array
    {
        $conversations = ChatConversation::forManager($manager->id)->get();

        $responseTimes = $conversations
            ->map(fn ($c) => $c->average_response_time)
            ->filter()
            ->values();

        return [
            'total_conversations' => $conversations->count(),
            'active_conversations' => $conversations->where('status', 'active')->count(),
            'closed_conversations' => $conversations->where('status', 'closed')->count(),
            'average_response_time' => $responseTimes->average() ?? 0,
            'total_messages' => ChatMessage::whereIn('conversation_id', $conversations->pluck('id'))
                ->where('sender_type', 'manager')
                ->count(),
        ];
    }

    protected function buildTelegramStatusText(ChatConversation $conversation, ChatMessage $message, bool $isRead): string
    {
        $statusLabel = $isRead ? 'Прочитано' : 'Доставлено';
        $statusIcon = $isRead ? '👁' : '🟢';
        $statusTime = ($isRead ? ($message->read_at ?: now()) : ($message->created_at ?: now()))->format('H:i');
        $visitorName = trim((string) ($conversation->visitor_name ?: 'Гость'));
        $messageText = trim(preg_replace('/\s+/u', ' ', (string) $message->message));
        $messagePreview = Str::limit($messageText !== '' ? $messageText : 'Сообщение без текста', 120);

        return "{$statusIcon} <b>{$statusLabel}</b> {$statusTime}\n"
            . "👤 " . $this->escapeTelegramHtml($visitorName) . "\n"
            . "💬 " . $this->escapeTelegramHtml($messagePreview) . "\n"
            . "<code>#CHAT{$conversation->id}</code>";
    }

    protected function escapeTelegramHtml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
