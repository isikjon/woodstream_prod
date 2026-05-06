<?php

namespace App\Console\Commands;

use App\Services\TelegramPostService;
use App\Services\WhatsappPostingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappPostTelegramCommand extends Command
{
    protected $signature = 'whatsapp:post-tg {url : Ссылка на пост в Telegram}';
    protected $description = 'Импортирует пост из Telegram и отправляет его в WhatsApp';

    public function handle(TelegramPostService $tgService, WhatsappPostingService $waService)
    {
        $url = $this->argument('url');
        $this->info("Разбираю ссылку: {$url}");

        if (preg_match('/t\.me\/c\/(\d+)\/(\d+)/', $url, $m)) {
            $channel   = '-100' . $m[1];
            $messageId = (int) $m[2];
        } elseif (preg_match('/t\.me\/([^\/]+)\/(\d+)/', $url, $m)) {
            $channel   = '@' . $m[1];
            $messageId = (int) $m[2];
        } else {
            $this->error('Неверный формат ссылки.');
            return 1;
        }

        $botToken = $tgService->getBotToken();
        $apiBase  = rtrim(config('services.telegram.api_url', 'https://api.telegram.org'), '/');

        // Узнаём числовой chat_id канала
        $this->info("Получаю info о канале {$channel}...");
        $chatResp = Http::timeout(15)->get("{$apiBase}/bot{$botToken}/getChat", [
            'chat_id' => $channel,
        ]);

        if (!$chatResp->successful() || !$chatResp->json('ok')) {
            $this->error('Не удалось получить информацию о канале. Бот добавлен как администратор?');
            $this->error($chatResp->body());
            return 1;
        }

        $channelChatId = $chatResp->json('result.id');
        $this->info("Chat ID канала: {$channelChatId}");

        // Пересылаем сообщение боту (в личку бота нельзя, используем TELEGRAM_NOTIFICATION_CHAT_ID)
        $notifyChat = env('TELEGRAM_NOTIFICATION_CHAT_ID');
        if (empty($notifyChat)) {
            $this->error('Не задан TELEGRAM_NOTIFICATION_CHAT_ID в .env');
            return 1;
        }

        $rawText = '';
        $allMessages = [];

        // Пересылаем целевое сообщение чтобы получить его данные
        $this->info("Пересылаю сообщение #{$messageId}...");
        $fwdResp = Http::timeout(30)->post("{$apiBase}/bot{$botToken}/forwardMessage", [
            'chat_id'      => $notifyChat,
            'from_chat_id' => $channelChatId,
            'message_id'   => $messageId,
        ]);

        if ($fwdResp->successful() && $fwdResp->json('ok')) {
            $fwdMsg       = $fwdResp->json('result');
            $fwdMsgId     = $fwdMsg['message_id'];
            $mediaGroupId = $fwdMsg['media_group_id'] ?? null;
            $rawText      = $fwdMsg['caption'] ?? $fwdMsg['text'] ?? '';
            $allMessages  = [$fwdMsg];

            if ($mediaGroupId) {
                $this->info("Обнаружен альбом (media_group_id: {$mediaGroupId}), собираю все фото...");

                // Перебираем соседние ID сообщений (±15) в поисках остальных фото альбома
                $forwardedIds = [$fwdMsgId];
                for ($offset = 1; $offset <= 15; $offset++) {
                    foreach ([$messageId - $offset, $messageId + $offset] as $candidateId) {
                        if ($candidateId <= 0) continue;

                        $r = Http::timeout(15)->post("{$apiBase}/bot{$botToken}/forwardMessage", [
                            'chat_id'      => $notifyChat,
                            'from_chat_id' => $channelChatId,
                            'message_id'   => $candidateId,
                        ]);

                        if (!$r->successful() || !$r->json('ok')) continue;

                        $msg = $r->json('result');
                        $forwardedIds[] = $msg['message_id'];

                        if (($msg['media_group_id'] ?? null) === $mediaGroupId) {
                            $allMessages[] = $msg;
                        } else {
                            // Вышли за пределы альбома — удаляем ненужное и прекращаем в эту сторону
                            Http::timeout(10)->post("{$apiBase}/bot{$botToken}/deleteMessage", [
                                'chat_id'    => $notifyChat,
                                'message_id' => $msg['message_id'],
                            ]);
                            break;
                        }
                    }
                }

                $this->info("Найдено сообщений в альбоме: " . count($allMessages));

                // Удаляем все пересланные (чистим чат)
                foreach ($forwardedIds as $id) {
                    Http::timeout(10)->post("{$apiBase}/bot{$botToken}/deleteMessage", [
                        'chat_id'    => $notifyChat,
                        'message_id' => $id,
                    ]);
                }
            } else {
                // Одиночное сообщение — удаляем пересланное
                Http::timeout(10)->post("{$apiBase}/bot{$botToken}/deleteMessage", [
                    'chat_id'    => $notifyChat,
                    'message_id' => $fwdMsgId,
                ]);
            }
        } else {
            $this->warn("Forward не удался, перехожу на публичный fallback: " . $fwdResp->body());
        }

        // Скачиваем фото и видео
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
            // Текст берём из любого сообщения где он есть
            if (empty($rawText)) {
                $rawText = $msg['caption'] ?? $msg['text'] ?? '';
            }
        }

        // Fallback: в некоторых каналах media_group_id не приходит при forwardMessage.
        // Тогда добираем медиа напрямую с публичной страницы поста.
        if (count($imagePaths) <= 1 && str_starts_with($channel, '@')) {
            $this->info("Проверяю публичную страницу поста для полного набора фото...");
            $publicData = $tgService->fetchPublicPostData($channel, $messageId);
            $publicImages = $tgService->downloadExternalImages($publicData['image_urls'] ?? [], $messageId);

            if (count($publicImages) > count($imagePaths)) {
                foreach ($imagePaths as $img) {
                    if ($img && file_exists(public_path($img))) {
                        @unlink(public_path($img));
                    }
                }
                $imagePaths = $publicImages;
                $this->info("По fallback получено фото: " . count($imagePaths));
            }

            if (empty(trim($rawText)) && !empty($publicData['text_plain'])) {
                $rawText = $publicData['text_plain'];
            }
        }

        $this->info("Скачано фото: " . count($imagePaths) . ", видео: " . count($videoPaths));
        $cleanupImages = $imagePaths;
        $cleanupVideos = $videoPaths;

        // Формируем текст для WhatsApp
        $waText = $tgService->formatTextForWhatsapp($rawText);

        // Коллаж если фото несколько
        if (count($imagePaths) > 1) {
            $this->info("Создаю коллаж из " . count($imagePaths) . " фото...");
            $collage = $tgService->createCollage($imagePaths);
            if ($collage) {
                $imagePaths = [$collage];
                $cleanupImages[] = $collage;
                $this->info("Коллаж создан: {$collage}");
            }
        }

        $this->info("Отправляю в WhatsApp...");
        $results = $waService->postToGroup($waText, $imagePaths, $videoPaths);

        foreach ($results as $res) {
            if (isset($res['idMessage'])) {
                $this->info("✅ Успешно! ID: {$res['idMessage']}");
            } else {
                $this->error("❌ Ошибка: " . json_encode($res, JSON_UNESCAPED_UNICODE));
            }
        }

        // Чистим временные файлы после отправки
        foreach (array_merge($cleanupImages, $cleanupVideos) as $file) {
            if (!$file) continue;
            $path = public_path($file);
            if (file_exists($path)) {
                @unlink($path);
            }
        }

        return 0;
    }
}
