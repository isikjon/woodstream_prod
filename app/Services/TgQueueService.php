<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TgQueueService
{
    protected string $queueDir;
    protected string $queueFile;
    protected string $imagesDir;
    protected string $postsDir;

    public function __construct()
    {
        $this->queueDir  = storage_path('app/tg-queue');
        $this->queueFile = $this->queueDir . '/queue.json';
        $this->imagesDir = $this->queueDir . '/images';
        $this->postsDir = $this->queueDir . '/posts';

        File::ensureDirectoryExists($this->queueDir, 0755);
        File::ensureDirectoryExists($this->imagesDir, 0755);
        File::ensureDirectoryExists($this->postsDir, 0755);

        if (!file_exists($this->queueFile)) {
            file_put_contents($this->queueFile, json_encode([], JSON_PRETTY_PRINT));
        }
    }

    // ─── Чтение / запись ──────────────────────────────────────────────────────

    public function getQueue(): array
    {
        $raw = file_get_contents($this->queueFile);
        $queue = json_decode($raw, true) ?? [];

        return array_map(fn (array $item) => $this->normalizePost($item), $queue);
    }

    protected function saveQueue(array $queue): void
    {
        $normalizedQueue = array_map(fn (array $item) => $this->normalizePost($item), array_values($queue));

        file_put_contents(
            $this->queueFile,
            json_encode($normalizedQueue, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );

        foreach ($normalizedQueue as $post) {
            $this->syncPostArtifacts($post);
        }
    }

    // ─── Добавить пост в очередь ──────────────────────────────────────────────

    public function addPost(array $data): ?array
    {
        $tgMsgId   = $data['message_id'] ?? null;
        $tgChannel = $data['channel'] ?? 'unknown';

        if (!$tgMsgId) return null;

        // Не дублируем
        $queue = $this->getQueue();
        foreach ($queue as $item) {
            if ($item['tg_message_id'] == $tgMsgId && $item['tg_channel'] === $tgChannel) {
                Log::info("[TgQueue] Пост {$tgMsgId} уже в очереди, пропускаем");
                return $item;
            }
        }

        $id = 'tg_' . $tgChannel . '_' . $tgMsgId . '_' . time();

        // Скачиваем изображения
        $localImages = [];
        foreach (($data['photo_urls'] ?? []) as $idx => $url) {
            $localPath = $this->downloadImage($url, $id, $idx);
            if ($localPath) {
                $localImages[] = $localPath;
            }
        }

        // Если картинок нет — не кладём в очередь (нечего постить в VK)
        if (empty($localImages) && empty($data['text'])) {
            Log::info("[TgQueue] Пост {$tgMsgId} без фото и текста — пропускаем");
            return null;
        }

        $post = [
            'id'             => $id,
            'tg_message_id'  => (int) $tgMsgId,
            'tg_channel'     => $tgChannel,
            'text'           => $data['text'] ?? '',
            'images'         => $localImages,  // пути относительно imagesDir
            'created_at'     => now()->toIso8601String(),
            'status'         => 'pending',
            'platforms'      => $this->defaultPlatformsState(),
            'sent_at'        => null,
            'tg_url'         => $data['tg_url'] ?? null,
            'publish_attempts' => 0,
            'last_attempt_at' => null,
            'last_check_at' => null,
            'last_error' => null,
            'last_log_file' => null,
            'last_output' => null,
        ];

        $queue[] = $post;
        $this->saveQueue($queue);

        Log::info("[TgQueue] Добавлен пост {$tgMsgId} из @{$tgChannel}, фото: " . count($localImages));

        return $post;
    }

    // ─── Статусы ──────────────────────────────────────────────────────────────

    public function markVerified(string $id, array $meta = []): bool
    {
        $queue = $this->getQueue();
        foreach ($queue as &$item) {
            if ($item['id'] === $id) {
                $item['status']  = 'verified';
                $item['sent_at'] = now()->toIso8601String();
                $item['last_attempt_at'] = $meta['last_attempt_at'] ?? now()->toIso8601String();
                $item['last_check_at'] = $meta['last_check_at'] ?? now()->toIso8601String();
                $item['last_error'] = null;
                $item['last_log_file'] = $meta['last_log_file'] ?? ($item['last_log_file'] ?? null);
                $item['last_output'] = $meta['last_output'] ?? ($item['last_output'] ?? null);
                $this->saveQueue($queue);
                return true;
            }
        }
        return false;
    }

    public function markSent(string $id, array $meta = []): bool
    {
        return $this->markVerified($id, $meta);
    }

    public function markFailed(string $id, string $error, array $meta = []): bool
    {
        $queue = $this->getQueue();
        foreach ($queue as &$item) {
            if ($item['id'] === $id) {
                $item['status'] = 'failed';
                $item['last_error'] = $error;
                $item['last_attempt_at'] = $meta['last_attempt_at'] ?? now()->toIso8601String();
                $item['last_check_at'] = $meta['last_check_at'] ?? ($item['last_check_at'] ?? null);
                $item['last_log_file'] = $meta['last_log_file'] ?? ($item['last_log_file'] ?? null);
                $item['last_output'] = $meta['last_output'] ?? ($item['last_output'] ?? null);
                $item['publish_attempts'] = max(
                    1,
                    (int) ($meta['publish_attempts'] ?? $item['publish_attempts'] ?? 0)
                );
                $this->saveQueue($queue);
                return true;
            }
        }

        return false;
    }

    public function markSkipped(string $id): bool
    {
        $queue = $this->getQueue();
        foreach ($queue as &$item) {
            if ($item['id'] === $id) {
                $item['status'] = 'skipped';
                $this->saveQueue($queue);
                return true;
            }
        }
        return false;
    }

    public function deletePost(string $id): bool
    {
        $queue = $this->getQueue();
        $filtered = array_filter($queue, fn($item) => $item['id'] !== $id);

        if (count($filtered) === count($queue)) return false;

        // Удаляем файлы изображений
        $post = current(array_filter($queue, fn($i) => $i['id'] === $id));
        if ($post) {
            foreach ($post['images'] as $imgFilename) {
                $fullPath = $this->imagesDir . '/' . $imgFilename;
                if (file_exists($fullPath)) {
                    unlink($fullPath);
                }
            }

            File::deleteDirectory($this->postsDir . '/' . $id);
        }

        $this->saveQueue($filtered);
        return true;
    }

    public function getPendingPosts(bool $includeFailed = true): array
    {
        $allowedStatuses = $includeFailed ? ['pending', 'failed'] : ['pending'];

        return array_values(array_filter(
            $this->getQueue(),
            fn($i) => in_array($i['status'], $allowedStatuses, true)
        ));
    }

    public function findPost(string $id): ?array
    {
        foreach ($this->getQueue() as $item) {
            if (($item['id'] ?? null) === $id) {
                return $item;
            }
        }

        return null;
    }

    public function updatePost(string $id, array $changes): ?array
    {
        $queue = $this->getQueue();
        foreach ($queue as &$item) {
            if ($item['id'] !== $id) {
                continue;
            }

            foreach ($changes as $key => $value) {
                $item[$key] = $value;
            }

            $item = $this->normalizePost($item);
            $this->saveQueue($queue);

            return $item;
        }

        return null;
    }

    public function resetPostStatus(string $id): ?array
    {
        $queue = $this->getQueue();
        foreach ($queue as &$item) {
            if ($item['id'] !== $id) {
                continue;
            }

            $item = $this->applyPendingReset($item);
            $item = $this->normalizePost($item);
            $this->saveQueue($queue);

            return $item;
        }

        return null;
    }

    public function resetStatuses(?array $ids = null): int
    {
        $queue = $this->getQueue();
        $targetIds = $ids ? array_fill_keys($ids, true) : null;
        $updated = 0;

        foreach ($queue as &$item) {
            if ($targetIds !== null && !isset($targetIds[$item['id']])) {
                continue;
            }

            $item = $this->applyPendingReset($item);
            $item = $this->normalizePost($item);
            $updated++;
        }

        if ($updated > 0) {
            $this->saveQueue($queue);
        }

        return $updated;
    }

    public function setPlatformMeta(string $id, string $platform, array $changes): ?array
    {
        $queue = $this->getQueue();
        foreach ($queue as &$item) {
            if ($item['id'] !== $id) {
                continue;
            }

            $platforms = $item['platforms'] ?? $this->defaultPlatformsState();
            $platforms[$platform] = array_merge(
                $this->defaultPlatformState(),
                $platforms[$platform] ?? [],
                $changes
            );

            $item['platforms'] = $platforms;
            $item = $this->normalizePost($item);
            $this->saveQueue($queue);

            return $item;
        }

        return null;
    }

    // ─── Получить содержимое изображения ─────────────────────────────────────

    public function getImagePath(string $id, string $filename): ?string
    {
        $path = $this->imagesDir . '/' . $filename;
        return file_exists($path) ? $path : null;
    }

    public function getImagePathById(string $postId, int $imageIndex): ?string
    {
        $queue = $this->getQueue();
        foreach ($queue as $item) {
            if ($item['id'] === $postId) {
                $images = $item['images'] ?? [];
                $filename = $images[$imageIndex] ?? null;
                if ($filename) {
                    $path = $this->imagesDir . '/' . $filename;
                    return file_exists($path) ? $path : null;
                }
            }
        }
        return null;
    }

    // ─── Перекачать фото для постов без изображений ──────────────────────────

    /**
     * Скачивает фото для одного поста через публичный Telegram embed.
     * Работает даже когда file_id уже не валиден — скрейпит t.me/{channel}/{id}?embed=1
     */
    public function refetchImages(string $postId): array
    {
        $queue = $this->getQueue();
        $result = ['ok' => false, 'downloaded' => 0, 'error' => null];

        foreach ($queue as &$item) {
            if ($item['id'] !== $postId) continue;

            $msgId   = $item['tg_message_id'];
            $channel = $item['tg_channel'];

            try {
                $photoUrls = $this->scrapeEmbedPhotos($channel, $msgId);

                if (empty($photoUrls)) {
                    $result['error'] = 'Фото не найдены на странице t.me';
                    break;
                }

                // Чистим старые несуществующие файлы
                $validImages = array_filter(
                    $item['images'] ?? [],
                    fn($f) => file_exists($this->imagesDir . '/' . $f)
                );

                // Скачиваем новые
                $downloaded = 0;
                foreach ($photoUrls as $idx => $url) {
                    $filename = $this->downloadImage($url, $postId, count($validImages) + $idx);
                    if ($filename) {
                        $validImages[] = $filename;
                        $downloaded++;
                    }
                }

                $item['images'] = array_values($validImages);
                $this->saveQueue($queue);

                $result['ok']         = $downloaded > 0;
                $result['downloaded'] = $downloaded;

                Log::info("[TgQueue] refetchImages: {$postId}, скачано: {$downloaded}");

            } catch (\Exception $e) {
                $result['error'] = $e->getMessage();
                Log::error("[TgQueue] refetchImages ошибка: " . $e->getMessage());
            }
            break;
        }

        return $result;
    }

    /**
     * Скрейпит фото из публичного embed t.me/{channel}/{msgId}?embed=1
     */
    public function scrapeEmbedPhotos(string $channel, int $msgId): array
    {
        $urls = [];

        try {
            $resp = Http::timeout(15)->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
            ])->get("https://t.me/{$channel}/{$msgId}?embed=1&single=1");

            if (!$resp->successful()) return [];

            $html = $resp->body();

            // background-image: url('...')
            preg_match_all(
                "/background-image:url\('(https:\/\/cdn[^']+)'\)/i",
                $html,
                $m1
            );
            $urls = array_merge($urls, $m1[1] ?? []);

            // og:image
            if (empty($urls)) {
                preg_match('/<meta property="og:image" content="([^"]+)"/i', $html, $m2);
                if (!empty($m2[1])) $urls[] = $m2[1];
            }

        } catch (\Exception $e) {
            Log::warning("[TgQueue] scrapeEmbedPhotos ошибка: " . $e->getMessage());
        }

        return array_values(array_unique($urls));
    }

    // ─── Скачать изображение ──────────────────────────────────────────────────

    public function downloadImage(string $url, string $postId, int $idx): ?string
    {
        try {
            $response = Http::timeout(30)->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (compatible; TgQueueBot/1.0)',
            ])->get($url);

            if (!$response->successful()) {
                Log::warning("[TgQueue] Не удалось скачать {$url}: HTTP " . $response->status());
                return null;
            }

            $ct  = $response->header('Content-Type') ?? 'image/jpeg';
            $ext = match (true) {
                str_contains($ct, 'png')  => 'png',
                str_contains($ct, 'webp') => 'webp',
                str_contains($ct, 'gif')  => 'gif',
                default                   => 'jpg',
            };

            $filename = "{$postId}_img{$idx}.{$ext}";
            $fullPath = $this->imagesDir . '/' . $filename;

            file_put_contents($fullPath, $response->body());

            return $filename;
        } catch (\Exception $e) {
            Log::error("[TgQueue] downloadImage ошибка: " . $e->getMessage(), ['url' => $url]);
            return null;
        }
    }

    // ─── Скачать фото через Telegram Bot API (по file_id) ────────────────────

    public function downloadTelegramPhoto(array $photoSizes, string $postId, int $idx): ?string
    {
        $botToken = config('services.telegram.post_bot_token')
            ?: env('TELEGRAM_POST_BOT_TOKEN', '');

        // Берём наибольший размер
        usort($photoSizes, fn($a, $b) => ($b['file_size'] ?? 0) - ($a['file_size'] ?? 0));
        $fileId = $photoSizes[0]['file_id'] ?? null;
        if (!$fileId) return null;

        try {
            $apiBase = rtrim(config('services.telegram.api_url', 'https://api.telegram.org'), '/');
            $fileResp = Http::get("{$apiBase}/bot{$botToken}/getFile", [
                'file_id' => $fileId,
            ]);

            if (!$fileResp->successful()) return null;

            $filePath = $fileResp->json('result.file_path');
            if (!$filePath) return null;

            $downloadUrl = "{$apiBase}/file/bot{$botToken}/{$filePath}";
            return $this->downloadImage($downloadUrl, $postId, $idx);
        } catch (\Exception $e) {
            Log::error("[TgQueue] downloadTelegramPhoto ошибка: " . $e->getMessage());
            return null;
        }
    }

    // ─── Быстрое сохранение только текста (фото скачивает браузер) ───────────

    public function addFromChannelPostTextOnly(array $channelPost, string $channelUsername = 'woodstream'): ?array
    {
        $msgId        = $channelPost['message_id'] ?? null;
        $text         = $channelPost['text'] ?? $channelPost['caption'] ?? '';
        $mediaGroupId = $channelPost['media_group_id'] ?? null;

        if (!$msgId) return null;

        // Медиагруппа: только первое сообщение создаёт запись
        if ($mediaGroupId) {
            $queue = $this->getQueue();
            foreach ($queue as $item) {
                if (($item['media_group_id'] ?? null) === $mediaGroupId && $item['tg_channel'] === $channelUsername) {
                    // Уже есть — обновляем текст если пришёл caption
                    if (!empty($text) && empty($item['text'])) {
                        foreach ($queue as &$q) {
                            if ($q['id'] === $item['id']) { $q['text'] = $text; break; }
                        }
                        $this->saveQueue($queue);
                    }
                    return $item;
                }
            }
        }

        $postId = 'tg_' . $channelUsername . '_' . $msgId . '_' . time();

        return $this->addPostDirect($msgId, $channelUsername, $text, [], $postId);
    }

    // ─── Парсинг поста из webhook channel_post ────────────────────────────────

    public function addFromChannelPost(array $channelPost, string $channelUsername = 'woodstream'): ?array
    {
        $msgId   = $channelPost['message_id'] ?? null;
        $text    = $channelPost['text'] ?? $channelPost['caption'] ?? '';
        $chatId  = $channelPost['chat']['id'] ?? 0;
        $mediaGroupId = $channelPost['media_group_id'] ?? null;

        if (!$msgId) return null;

        $postId = 'tg_' . $channelUsername . '_' . $msgId . '_' . time();

        // Если уже обрабатываем эту медиагруппу — добавляем фото к существующему посту
        if ($mediaGroupId) {
            return $this->addMediaGroupPhoto($channelPost, $channelUsername, $mediaGroupId, $postId, $text);
        }

        $localImages = [];
        if (isset($channelPost['photo'])) {
            $img = $this->downloadTelegramPhoto($channelPost['photo'], $postId, 0);
            if ($img) $localImages[] = $img;
        }

        // Напрямую через addPostDirect — addPost не умеет принимать уже скачанные файлы
        return $this->addPostDirect($msgId, $channelUsername, $text, $localImages, $postId);
    }

    // Добавить пост напрямую (с уже скачанными изображениями)
    public function addPostDirect(int $msgId, string $channel, string $text, array $localImages, ?string $forcedId = null): ?array
    {
        $queue = $this->getQueue();

        // Не дублируем
        foreach ($queue as $item) {
            if ($item['tg_message_id'] == $msgId && $item['tg_channel'] === $channel) {
                return $item;
            }
        }

        if (empty($localImages) && empty(trim($text))) return null;

        $id = $forcedId ?: ('tg_' . $channel . '_' . $msgId . '_' . time());

        $post = [
            'id'            => $id,
            'tg_message_id' => $msgId,
            'tg_channel'    => $channel,
            'text'          => $text,
            'images'        => $localImages,
            'created_at'    => now()->toIso8601String(),
            'status'        => 'pending',
            'platforms'     => $this->defaultPlatformsState(),
            'sent_at'       => null,
            'tg_url'        => "https://t.me/{$channel}/{$msgId}",
            'publish_attempts' => 0,
            'last_attempt_at' => null,
            'last_check_at' => null,
            'last_error' => null,
            'last_log_file' => null,
            'last_output' => null,
        ];

        $queue[] = $post;
        $this->saveQueue($queue);

        Log::info("[TgQueue] Добавлен пост (direct) {$msgId}, фото: " . count($localImages));

        return $post;
    }

    // Медиагруппы: добавляем фото к уже существующему посту группы
    protected function addMediaGroupPhoto(array $channelPost, string $channel, string $mediaGroupId, string $postId, string $text): ?array
    {
        $msgId = $channelPost['message_id'];
        $queue = $this->getQueue();

        // Ищем пост с этой медиагруппой
        foreach ($queue as &$item) {
            if (($item['media_group_id'] ?? null) === $mediaGroupId && $item['tg_channel'] === $channel) {
                // Добавляем фото к существующему посту
                if (isset($channelPost['photo'])) {
                    $imgIdx = count($item['images']);
                    $img = $this->downloadTelegramPhoto($channelPost['photo'], $item['id'], $imgIdx);
                    if ($img) {
                        $item['images'][] = $img;
                        if (!empty($text) && empty($item['text'])) {
                            $item['text'] = $text;
                        }
                        $this->saveQueue($queue);
                        Log::info("[TgQueue] Добавлено фото к медиагруппе {$mediaGroupId}");
                    }
                }
                return $item;
            }
        }
        unset($item);

        // Первое фото медиагруппы — создаём новый пост
        $localImages = [];
        if (isset($channelPost['photo'])) {
            $img = $this->downloadTelegramPhoto($channelPost['photo'], $postId, 0);
            if ($img) $localImages[] = $img;
        }

        $post = [
            'id'             => $postId,
            'tg_message_id'  => $msgId,
            'tg_channel'     => $channel,
            'media_group_id' => $mediaGroupId,
            'text'           => $text,
            'images'         => $localImages,
            'created_at'     => now()->toIso8601String(),
            'status'         => 'pending',
            'platforms'      => $this->defaultPlatformsState(),
            'sent_at'        => null,
            'tg_url'         => "https://t.me/{$channel}/{$msgId}",
            'publish_attempts' => 0,
            'last_attempt_at' => null,
            'last_check_at' => null,
            'last_error' => null,
            'last_log_file' => null,
            'last_output' => null,
        ];

        $queue[] = $post;
        $this->saveQueue($queue);

        Log::info("[TgQueue] Создан пост медиагруппы {$mediaGroupId}");
        return $post;
    }

    protected function normalizePost(array $item): array
    {
        $item['images'] = array_values($item['images'] ?? []);
        $item['status'] = $item['status'] ?? 'pending';
        if ($item['status'] === 'sent') {
            $item['status'] = 'verified';
        }
        $item['platforms'] = array_merge(
            $this->defaultPlatformsState(),
            array_map(
                fn ($platformState) => array_merge($this->defaultPlatformState(), is_array($platformState) ? $platformState : []),
                $item['platforms'] ?? []
            )
        );
        $item['sent_at'] = $item['sent_at'] ?? null;
        $item['publish_attempts'] = (int) ($item['publish_attempts'] ?? 0);
        $item['last_attempt_at'] = $item['last_attempt_at'] ?? null;
        $item['last_check_at'] = $item['last_check_at'] ?? null;
        $item['last_error'] = $item['last_error'] ?? null;
        $item['last_log_file'] = $item['last_log_file'] ?? null;
        $item['last_output'] = $item['last_output'] ?? null;
        if (!empty($item['id'])) {
            $artifactPaths = $this->artifactPaths($item['id']);
            $item['post_dir'] = $artifactPaths['dir_rel'];
            $item['text_file'] = $artifactPaths['text_rel'];
            $item['meta_file'] = $artifactPaths['meta_rel'];
        }

        return $item;
    }

    protected function applyPendingReset(array $item): array
    {
        $item['status'] = 'pending';
        $item['sent_at'] = null;
        $item['last_error'] = null;
        $item['last_attempt_at'] = null;
        $item['last_check_at'] = null;
        $item['platforms'] = $this->defaultPlatformsState();

        return $item;
    }

    protected function defaultPlatformsState(): array
    {
        return [
            'vk' => $this->defaultPlatformState(),
            'whatsapp' => $this->defaultPlatformState(),
        ];
    }

    protected function defaultPlatformState(): array
    {
        return [
            'status' => 'pending',
            'sent_at' => null,
            'last_error' => null,
            'last_attempt_at' => null,
            'last_check_at' => null,
        ];
    }

    protected function artifactPaths(string $postId): array
    {
        $safePostId = trim($postId);
        $dirRel = $safePostId;
        $dirAbs = $this->postsDir . '/' . $dirRel;
        $mediaDirAbs = $dirAbs . '/media';

        return [
            'dir_rel' => 'posts/' . $dirRel,
            'dir_abs' => $dirAbs,
            'media_dir_abs' => $mediaDirAbs,
            'text_rel' => 'posts/' . $dirRel . '/text.txt',
            'text_abs' => $dirAbs . '/text.txt',
            'meta_rel' => 'posts/' . $dirRel . '/post.json',
            'meta_abs' => $dirAbs . '/post.json',
        ];
    }

    protected function syncPostArtifacts(array $post): void
    {
        $postId = trim((string) ($post['id'] ?? ''));
        if ($postId === '') {
            return;
        }

        $paths = $this->artifactPaths($postId);
        File::ensureDirectoryExists($paths['media_dir_abs'], 0755, true);

        file_put_contents($paths['text_abs'], (string) ($post['text'] ?? ''), LOCK_EX);

        $expectedCopies = [];
        foreach (($post['images'] ?? []) as $index => $relativeImagePath) {
            $sourcePath = $this->imagesDir . '/' . ltrim((string) $relativeImagePath, '/');
            if (!is_file($sourcePath)) {
                continue;
            }

            $targetName = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) . '-' . basename($relativeImagePath);
            $targetPath = $paths['media_dir_abs'] . '/' . $targetName;
            if (!is_file($targetPath) || sha1_file($targetPath) !== sha1_file($sourcePath)) {
                copy($sourcePath, $targetPath);
            }
            $expectedCopies[$targetPath] = true;
        }

        foreach (glob($paths['media_dir_abs'] . '/*') ?: [] as $existingPath) {
            if (!isset($expectedCopies[$existingPath])) {
                @unlink($existingPath);
            }
        }

        $meta = $post;
        $meta['post_dir'] = $paths['dir_rel'];
        $meta['text_file'] = $paths['text_rel'];
        $meta['meta_file'] = $paths['meta_rel'];
        file_put_contents(
            $paths['meta_abs'],
            json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }
}
