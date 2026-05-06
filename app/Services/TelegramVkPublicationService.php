<?php

namespace App\Services;

use App\Models\TelegramVkPost;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramVkPublicationService
{
    public function __construct(
        protected TelegramPostService $telegramPostService,
        protected VkPostingService $vkPostingService,
    ) {
        $this->ensurePublishingDatabaseExists();
    }

    public function ingestFromChannelPost(array $post, string $channelUsername, string $source = 'webhook'): TelegramVkPost
    {
        $messageId = (int) ($post['message_id'] ?? 0);
        if ($messageId <= 0) {
            throw new \InvalidArgumentException('channel_post не содержит message_id');
        }

        $mediaGroupId = $post['media_group_id'] ?? null;
        $uniqueKey = $mediaGroupId
            ? "mg:{$channelUsername}:{$mediaGroupId}"
            : "msg:{$channelUsername}:{$messageId}";

        $record = TelegramVkPost::firstOrNew(['tg_unique_key' => $uniqueKey]);
        $now = now();
        $text = trim((string) ($post['text'] ?? $post['caption'] ?? ''));

        if (!$record->exists) {
            $record->fill([
                'tg_channel' => $channelUsername,
                'tg_message_id' => $messageId,
                'tg_media_group_id' => $mediaGroupId,
                'tg_post_url' => "https://t.me/{$channelUsername}/{$messageId}",
                'source' => $source,
                'status' => 'pending',
                'images' => [],
                'videos' => [],
                'media_keys' => [],
                'first_seen_at' => $now,
            ]);
        }

        $record->tg_channel = $channelUsername;
        $record->tg_message_id = $record->tg_message_id
            ? min((int) $record->tg_message_id, $messageId)
            : $messageId;
        $record->tg_media_group_id = $mediaGroupId;
        $record->tg_post_url = "https://t.me/{$channelUsername}/{$record->tg_message_id}";
        $record->source = $source;
        $record->last_seen_at = $now;
        $record->raw_payload = $post;

        if ($text !== '') {
            $record->text = $text;
            $record->title = $this->telegramPostService->extractTitle($text);
        } elseif (empty($record->title)) {
            $record->title = $this->buildFallbackTitle($post);
        }

        $images = $record->images ?? [];
        $videos = $record->videos ?? [];
        $mediaKeys = $record->media_keys ?? [];

        $photoMediaKey = $this->extractPhotoMediaKey($post);
        if ($photoMediaKey && !in_array($photoMediaKey, $mediaKeys, true)) {
            $path = $this->downloadTelegramPhotoToPublic(
                $post['photo'],
                $channelUsername,
                $record->tg_message_id ?: $messageId,
                count($images)
            );
            if ($path) {
                $images[] = $path;
                $mediaKeys[] = $photoMediaKey;
            }
        }

        $videoMediaKey = $this->extractVideoMediaKey($post);
        if ($videoMediaKey && !in_array($videoMediaKey, $mediaKeys, true)) {
            $path = $this->downloadTelegramVideoToPublic(
                $post['video'],
                $channelUsername,
                $record->tg_message_id ?: $messageId,
                count($videos)
            );
            if ($path) {
                $videos[] = $path;
                $mediaKeys[] = $videoMediaKey;
            }
        }

        $record->images = array_values($images);
        $record->videos = array_values($videos);
        $record->media_keys = array_values($mediaKeys);
        $record->save();

        return $record;
    }

    public function ingestFromScrapedPost(array $post, string $channelUsername, string $source = 'scrape'): TelegramVkPost
    {
        $messageId = (int) ($post['message_id'] ?? 0);
        if ($messageId <= 0) {
            throw new \InvalidArgumentException('scraped post не содержит message_id');
        }

        $uniqueKey = "msg:{$channelUsername}:{$messageId}";
        $record = TelegramVkPost::firstOrNew(['tg_unique_key' => $uniqueKey]);
        $now = now();
        $text = trim((string) ($post['text'] ?? ''));

        if (!$record->exists) {
            $record->fill([
                'tg_channel' => $channelUsername,
                'tg_message_id' => $messageId,
                'tg_post_url' => $post['tg_url'] ?? "https://t.me/{$channelUsername}/{$messageId}",
                'source' => $source,
                'status' => 'pending',
                'images' => [],
                'videos' => [],
                'media_keys' => [],
                'first_seen_at' => $now,
            ]);
        }

        $record->tg_channel = $channelUsername;
        $record->tg_message_id = $messageId;
        $record->tg_post_url = $post['tg_url'] ?? "https://t.me/{$channelUsername}/{$messageId}";
        $record->source = $source;
        $record->last_seen_at = $now;
        $record->raw_payload = $post;

        if ($text !== '') {
            $record->text = $text;
            $record->title = $this->telegramPostService->extractTitle($text);
        } elseif (empty($record->title)) {
            $record->title = 'Запись от ' . now()->format('d.m.Y');
        }

        $images = $record->images ?? [];
        $mediaKeys = $record->media_keys ?? [];
        foreach (($post['photo_urls'] ?? []) as $index => $url) {
            $mediaKey = 'url:' . sha1($url);
            if (in_array($mediaKey, $mediaKeys, true)) {
                continue;
            }

            $path = $this->downloadRemoteImageToPublic($url, $channelUsername, $messageId, count($images) + $index);
            if ($path) {
                $images[] = $path;
                $mediaKeys[] = $mediaKey;
            }
        }

        $record->images = array_values(array_unique($images));
        $record->media_keys = array_values(array_unique($mediaKeys));
        $record->save();

        return $record;
    }

    public function publishPending(int $limit = 10, bool $includeFailed = false): array
    {
        if (!$this->vkPostingService->isConfigured()) {
            throw new \RuntimeException('VK не настроен. Заполните VK_ACCESS_TOKEN и VK_COMMUNITY_ID.');
        }

        $statuses = $includeFailed ? ['pending', 'failed'] : ['pending'];
        $query = TelegramVkPost::whereIn('status', $statuses)
            ->orderBy('first_seen_at')
            ->orderBy('id');

        if ($limit > 0) {
            $query->limit($limit);
        }

        $rows = $query->get();
        $published = 0;
        $failed = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            if (!$this->isReadyForPublishing($row)) {
                $skipped++;
                continue;
            }

            $result = $this->publishRecord($row);
            if ($result) {
                $published++;
            } else {
                $failed++;
            }
        }

        return [
            'total' => $rows->count(),
            'published' => $published,
            'failed' => $failed,
            'skipped' => $skipped,
        ];
    }

    public function publishRecord(TelegramVkPost $record): ?int
    {
        $record->publish_attempts = (int) $record->publish_attempts + 1;
        $record->publish_attempted_at = now();
        $record->publish_error = null;
        $record->save();

        $title = trim((string) ($record->title ?? ''));
        $text = trim((string) ($record->text ?? ''));
        $htmlText = $text === ''
            ? ''
            : '<p>' . nl2br(htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')) . '</p>';

        try {
            $postId = $this->vkPostingService->postRawToChannel(
                $title,
                $htmlText,
                $record->images ?? [],
                $record->videos ?? [],
                ''
            );

            if ($postId) {
                $record->status = 'published';
                $record->vk_post_id = $postId;
                $record->vk_published_at = now();
                $record->publish_error = null;
                $record->save();

                return $postId;
            }

            $record->status = 'failed';
            $record->publish_error = 'VK вернул пустой post_id';
            $record->save();

            return null;
        } catch (\Throwable $e) {
            $record->status = 'failed';
            $record->publish_error = mb_substr($e->getMessage(), 0, 1000);
            $record->save();

            Log::error('[TelegramVkPublicationService] publish error', [
                'record_id' => $record->id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function isReadyForPublishing(TelegramVkPost $record): bool
    {
        if ($record->isPublished()) {
            return false;
        }

        if ($record->tg_media_group_id) {
            $quietSeconds = (int) env('TGVK_MEDIA_GROUP_QUIET_SECONDS', 15);
            if ($record->last_seen_at && $record->last_seen_at->diffInSeconds(now()) < $quietSeconds) {
                return false;
            }
        }

        return true;
    }

    protected function ensurePublishingDatabaseExists(): void
    {
        $connectionName = env('TGVK_DB_CONNECTION', 'publishing');
        $driver = config("database.connections.{$connectionName}.driver");

        if ($driver !== 'sqlite') {
            return;
        }

        $dbPath = config("database.connections.{$connectionName}.database");
        if (!$dbPath || $dbPath === ':memory:') {
            return;
        }

        File::ensureDirectoryExists(dirname($dbPath), 0755);
        if (!File::exists($dbPath)) {
            File::put($dbPath, '');
        }
    }

    protected function buildFallbackTitle(array $post): string
    {
        if (isset($post['video'])) {
            return 'Видео от ' . now()->format('d.m.Y');
        }

        if (isset($post['photo'])) {
            return 'Фото от ' . now()->format('d.m.Y');
        }

        return 'Запись от ' . now()->format('d.m.Y');
    }

    protected function extractPhotoMediaKey(array $post): ?string
    {
        if (!isset($post['photo']) || !is_array($post['photo']) || empty($post['photo'])) {
            return null;
        }

        $largest = $post['photo'][array_key_last($post['photo'])];
        return 'photo:' . ($largest['file_unique_id'] ?? $largest['file_id'] ?? sha1(json_encode($largest)));
    }

    protected function extractVideoMediaKey(array $post): ?string
    {
        if (!isset($post['video']) || !is_array($post['video'])) {
            return null;
        }

        return 'video:' . ($post['video']['file_unique_id'] ?? $post['video']['file_id'] ?? sha1(json_encode($post['video'])));
    }

    protected function downloadTelegramPhotoToPublic(array $photoSizes, string $channelUsername, int $messageId, int $index): ?string
    {
        usort($photoSizes, fn ($a, $b) => ($b['file_size'] ?? 0) <=> ($a['file_size'] ?? 0));
        $fileId = $photoSizes[0]['file_id'] ?? null;
        if (!$fileId) {
            return null;
        }

        $fileInfo = $this->resolveTelegramFile($fileId);
        if (!$fileInfo) {
            return null;
        }

        return $this->downloadTelegramFileToPublic(
            $fileInfo['file_path'],
            $channelUsername,
            $messageId,
            $index,
            $fileInfo['content_type']
        );
    }

    protected function downloadTelegramVideoToPublic(array $video, string $channelUsername, int $messageId, int $index): ?string
    {
        $fileId = $video['file_id'] ?? null;
        if (!$fileId) {
            return null;
        }

        $fileInfo = $this->resolveTelegramFile($fileId);
        if (!$fileInfo) {
            return null;
        }

        return $this->downloadTelegramFileToPublic(
            $fileInfo['file_path'],
            $channelUsername,
            $messageId,
            $index,
            $fileInfo['content_type']
        );
    }

    protected function resolveTelegramFile(string $fileId): ?array
    {
        $apiBase = rtrim(config('services.telegram.api_url', 'https://api.telegram.org'), '/');
        $botToken = $this->telegramPostService->getBotToken();

        $response = Http::timeout(20)->get("{$apiBase}/bot{$botToken}/getFile", [
            'file_id' => $fileId,
        ]);

        if (!$response->successful()) {
            return null;
        }

        $filePath = $response->json('result.file_path');
        if (!$filePath) {
            return null;
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $contentType = match ($extension) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'mp4' => 'video/mp4',
            'mov' => 'video/quicktime',
            default => str_starts_with($filePath, 'videos/') ? 'video/mp4' : 'image/jpeg',
        };

        return [
            'file_path' => $filePath,
            'content_type' => $contentType,
        ];
    }

    protected function downloadTelegramFileToPublic(
        string $telegramFilePath,
        string $channelUsername,
        int $messageId,
        int $index,
        string $contentType
    ): ?string {
        $apiBase = rtrim(config('services.telegram.api_url', 'https://api.telegram.org'), '/');
        $botToken = $this->telegramPostService->getBotToken();
        $downloadUrl = "{$apiBase}/file/bot{$botToken}/{$telegramFilePath}";

        $response = Http::timeout(120)->get($downloadUrl);
        if (!$response->successful()) {
            return null;
        }

        $extension = $this->guessExtension($contentType, $telegramFilePath);
        $relativeDir = 'images/uploads/tg-vk';
        $absoluteDir = public_path($relativeDir);
        File::ensureDirectoryExists($absoluteDir, 0755);

        $fileName = "{$channelUsername}_{$messageId}_{$index}_" . substr(sha1($telegramFilePath), 0, 10) . ".{$extension}";
        File::put("{$absoluteDir}/{$fileName}", $response->body());

        return "{$relativeDir}/{$fileName}";
    }

    protected function downloadRemoteImageToPublic(string $url, string $channelUsername, int $messageId, int $index): ?string
    {
        $response = Http::timeout(60)->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
            'Referer' => 'https://t.me/',
        ])->get($url);

        if (!$response->successful()) {
            return null;
        }

        $contentType = $response->header('Content-Type', 'image/jpeg');
        $extension = $this->guessExtension($contentType, $url);
        $relativeDir = 'images/uploads/tg-vk';
        $absoluteDir = public_path($relativeDir);
        File::ensureDirectoryExists($absoluteDir, 0755);

        $fileName = "{$channelUsername}_{$messageId}_{$index}_" . substr(sha1($url), 0, 10) . ".{$extension}";
        File::put("{$absoluteDir}/{$fileName}", $response->body());

        return "{$relativeDir}/{$fileName}";
    }

    protected function guessExtension(string $contentType, string $source): string
    {
        $contentType = strtolower(trim(explode(';', $contentType)[0] ?? ''));
        if (str_contains($contentType, 'png')) {
            return 'png';
        }
        if (str_contains($contentType, 'webp')) {
            return 'webp';
        }
        if (str_contains($contentType, 'gif')) {
            return 'gif';
        }
        if (str_contains($contentType, 'mp4')) {
            return 'mp4';
        }
        if (str_contains($contentType, 'quicktime')) {
            return 'mov';
        }

        $path = parse_url($source, PHP_URL_PATH) ?: $source;
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return $extension ?: 'jpg';
    }
}
