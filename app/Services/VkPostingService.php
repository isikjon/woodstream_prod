<?php

namespace App\Services;

use App\Models\Blog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VkPostingService
{
    protected string $accessToken;
    protected string $communityId;
    protected string $channelId;
    protected string $apiVersion;
    protected string $apiBase = 'https://api.vk.com/method/';

    public function __construct()
    {
        $this->accessToken = config('services.vk.access_token', '');
        $this->communityId = config('services.vk.community_id', '');
        $this->channelId   = config('services.vk.channel_id', '') ?: $this->communityId;
        $this->apiVersion  = config('services.vk.api_version', '5.199');
    }

    public function isConfigured(): bool
    {
        return !empty($this->accessToken) && !empty($this->communityId);
    }

    public function postToChannel(Blog $blog, ?string $videoPath = null): ?int
    {
        if (!$this->isConfigured()) {
            Log::warning('[VK] Не настроен: пропускаем постинг в канал');
            return null;
        }

        if ($blog->vk_channel_post_id) {
            return $blog->vk_channel_post_id;
        }

        $ownerId = '-' . $this->channelId;
        $postId  = $this->publishWallPost($blog, $ownerId, $videoPath);

        if ($postId) {
            $blog->update([
                'vk_channel_post_id'      => $postId,
                'posted_to_vk_channel_at' => now(),
            ]);
            Log::info('[VK] Канал: пост опубликован', ['blog_id' => $blog->id, 'vk_post_id' => $postId]);
        }

        return $postId;
    }

    public function postToWall(Blog $blog, ?string $videoPath = null): ?int
    {
        if (!$this->isConfigured()) {
            return null;
        }

        if ($blog->vk_wall_post_id) {
            return $blog->vk_wall_post_id;
        }

        $ownerId = '-' . $this->communityId;
        $postId  = $this->publishWallPost($blog, $ownerId, $videoPath);

        if ($postId) {
            $blog->update([
                'vk_wall_post_id'      => $postId,
                'posted_to_vk_wall_at' => now(),
            ]);
            Log::info('[VK] Стена: пост опубликован', ['blog_id' => $blog->id, 'vk_post_id' => $postId]);
        }

        return $postId;
    }

    public function postRawToChannel(
        string $title,
        string $htmlText,
        array $imagePaths,
        array $videoPaths,
        string $tags = ''
    ): ?int {
        if (!$this->isConfigured()) {
            return null;
        }

        $ownerId = '-' . $this->channelId;
        $text    = $this->buildRawPostText($title, $htmlText, $tags);
        $attachments = [];

        foreach ($videoPaths as $vp) {
            if (count($attachments) >= 10) break;
            $localPath = public_path(ltrim(str_replace('\\', '/', $vp), '/'));
            if (file_exists($localPath)) {
                $att = $this->uploadVideo($localPath, $ownerId, $title ?: 'Видео');
                if ($att) $attachments[] = $att;
            }
        }

        foreach ($imagePaths as $ip) {
            if (count($attachments) >= 10) break;
            $localPath = public_path(ltrim(str_replace('\\', '/', $ip), '/'));
            if (file_exists($localPath)) {
                $att = $this->uploadPhoto($localPath, $ownerId);
                if ($att) $attachments[] = $att;
            }
        }

        if (empty($attachments) && empty(trim($text))) {
            return null;
        }

        $params = [
            'owner_id'     => $ownerId,
            'from_group'   => 1,
            'message'      => $text,
            'access_token' => $this->accessToken,
            'v'            => $this->apiVersion,
        ];

        if (!empty($attachments)) {
            $params['attachments'] = implode(',', $attachments);
        }

        try {
            $response = Http::timeout(30)->asForm()->post($this->apiBase . 'wall.post', $params);
            $body = $response->json();

            if (isset($body['error'])) {
                Log::error('[VK] wall.post raw ошибка', ['error' => $body['error']]);
                return null;
            }

            $postId = $body['response']['post_id'] ?? null;
            if ($postId) {
                Log::info('[VK] Канал (raw): пост опубликован', ['vk_post_id' => $postId]);
            }

            return $postId;
        } catch (\Throwable $e) {
            Log::error('[VK] wall.post raw exception', ['error' => $e->getMessage()]);
            return null;
        }
    }

    protected function publishWallPost(Blog $blog, string $ownerId, ?string $videoPath = null): ?int
    {
        $text        = $this->buildPostText($blog);
        $attachments = $this->prepareWallAttachments($blog, $ownerId, $videoPath);

        $params = [
            'owner_id'     => $ownerId,
            'from_group'   => 1,
            'message'      => $text,
            'access_token' => $this->accessToken,
            'v'            => $this->apiVersion,
        ];

        if (!empty($attachments)) {
            $params['attachments'] = implode(',', $attachments);
        }

        if (empty($params['attachments']) && empty(trim($text))) {
            return null;
        }

        try {
            $response = Http::timeout(30)->asForm()->post($this->apiBase . 'wall.post', $params);
            $body = $response->json();

            if (isset($body['error'])) {
                Log::error('[VK] wall.post ошибка', ['error' => $body['error'], 'blog_id' => $blog->id]);
                return null;
            }

            return $body['response']['post_id'] ?? null;
        } catch (\Throwable $e) {
            Log::error('[VK] wall.post exception', ['error' => $e->getMessage()]);
            return null;
        }
    }

    protected function prepareWallAttachments(Blog $blog, string $ownerId, ?string $videoPath = null): array
    {
        $attachments = [];

        $rawVideoPath = $videoPath ?: ($blog->getAttributes()['video_path'] ?? null);
        if ($rawVideoPath) {
            foreach (array_filter(array_map('trim', explode(',', $rawVideoPath))) as $vp) {
                if (count($attachments) >= 10) break;
                $localPath = public_path(ltrim(str_replace('\\', '/', $vp), '/'));
                if (file_exists($localPath)) {
                    $att = $this->uploadVideo($localPath, $ownerId, $blog->name ?? 'Видео');
                    if ($att) $attachments[] = $att;
                }
            }
        }

        $photoPaths = [];
        if ($blog->image) $photoPaths[] = $blog->image;

        $blogText = $blog->getAttributes()['text'] ?? '';
        if (preg_match_all('/<img[^>]+src=["\']([^"\']+)["\']/', $blogText, $imgMatches)) {
            foreach ($imgMatches[1] as $imgUrl) {
                $rel = ltrim(preg_replace('#^https?://[^/]+/#', '', $imgUrl), '/');
                if (!empty($rel) && !in_array($rel, $photoPaths)) $photoPaths[] = $rel;
            }
        }

        foreach ($photoPaths as $photo) {
            if (count($attachments) >= 10) break;
            $localPath = public_path(ltrim(str_replace('\\', '/', $photo), '/'));
            if (!file_exists($localPath)) continue;
            $att = $this->uploadPhoto($localPath, $ownerId);
            if ($att) $attachments[] = $att;
        }

        return $attachments;
    }

    protected function buildPostText(Blog $blog): string
    {
        $title = strip_tags($blog->name ?? '');
        $text  = $this->convertHtmlToVkText($blog->text ?? '');
        $text  = $this->replaceManagerContacts($text);
        $body  = trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        $isAutoTitle = preg_match('/^(Фото|Видео|Запись) от \d{2}\.\d{2}\.\d{4}$/u', $title);
        $parts = [];

        if (!empty($title) && !$isAutoTitle) {
            $parts[] = $title;
        }

        if (!empty($body)) {
            $parts[] = mb_strlen($body) > 4000 ? mb_substr($body, 0, 4000) . '...' : $body;
        }

        if (!$isAutoTitle || !empty($body)) {
            $parts[] = "\n\u{1F517} " . url('/blog/' . $blog->slug);
        }

        $tags = $blog->getAttributes()['tags'] ?? '';
        if (!empty($tags)) {
            $parts[] = implode(' ', array_map(fn($t) => '#' . trim($t), explode(',', $tags)));
        }

        return implode("\n\n", $parts);
    }

    protected function buildRawPostText(string $title, string $htmlText, string $tags): string
    {
        $isAutoTitle = (bool) preg_match('/^(Фото|Видео|Запись) от \d{2}\.\d{2}\.\d{4}$/u', $title);
        $text = $this->convertHtmlToVkText($htmlText);
        $text = $this->replaceManagerContacts($text);
        $body = trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        $parts = [];

        if (!empty($title) && !$isAutoTitle) {
            $parts[] = $title;
        }

        if (!empty($body)) {
            $parts[] = mb_strlen($body) > 4000 ? mb_substr($body, 0, 4000) . '...' : $body;
        }

        if (!empty($tags)) {
            $parts[] = implode(' ', array_map(fn($t) => '#' . trim($t), explode(',', $tags)));
        }

        return implode("\n\n", $parts);
    }

    protected function convertHtmlToVkText(string $html): string
    {
        if (empty($html)) return '';

        $text = preg_replace_callback('/<s>(.*?)<\/s>/iu', function ($matches) {
            return $this->unicodeStrikethrough(strip_tags($matches[1]));
        }, $html);

        $text = str_ireplace(['<br>', '<br/>', '<br />'], "\n", $text);
        $text = preg_replace('/<\/(p|div|h[1-6])>/i', "\n", $text);

        return strip_tags($text);
    }

    protected function unicodeStrikethrough(string $str): string
    {
        $chars = preg_split('//u', $str, -1, PREG_SPLIT_NO_EMPTY);
        if (!$chars) return $str;

        $res = '';
        foreach ($chars as $char) {
            $res .= $char . "\xCC\xB6";
        }

        return $res;
    }

    protected function replaceManagerContacts(string $text): string
    {
        static $managers = null;
        if ($managers === null) {
            try {
                $managers = \App\Models\DutyManager::all();
            } catch (\Throwable $e) {
                $managers = collect();
            }
        }

        foreach ($managers as $manager) {
            if (empty($manager->telegram) || empty($manager->vk)) continue;

            $pureUsername = ltrim(trim($manager->telegram), '@');
            if (empty($pureUsername)) continue;

            $vk = trim($manager->vk);
            $text = preg_replace('/@' . preg_quote($pureUsername, '/') . '\b/i', $vk, $text);
            $text = str_ireplace(['https://t.me/' . $pureUsername, 'http://t.me/' . $pureUsername, 't.me/' . $pureUsername, '@' . $pureUsername], $vk, $text);
        }

        return $text;
    }

    public function uploadVideo(string $localPath, string $ownerId, string $title = 'Видео'): ?string
    {
        try {
            $groupId = ltrim($ownerId, '-');

            $serverRes = Http::timeout(15)->asForm()->post($this->apiBase . 'video.save', [
                'group_id'     => $groupId,
                'name'         => mb_substr($title, 0, 128),
                'is_private'   => 0,
                'wallpost'     => 0,
                'access_token' => $this->accessToken,
                'v'            => $this->apiVersion,
            ])->json();

            if (isset($serverRes['error'])) return null;

            $uploadUrl  = $serverRes['response']['upload_url'] ?? null;
            $videoId    = $serverRes['response']['video_id']   ?? null;
            $videoOwner = $serverRes['response']['owner_id']   ?? ('-' . $groupId);

            if (!$uploadUrl || !$videoId) return null;

            $uploadRes = Http::timeout(300)
                ->attach('video_file', file_get_contents($localPath), basename($localPath))
                ->post($uploadUrl);

            if (!$uploadRes->successful()) return null;

            return "video{$videoOwner}_{$videoId}";
        } catch (\Throwable $e) {
            Log::error('[VK] uploadVideo exception', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function uploadPhoto(string $localPath, string $ownerId): ?string
    {
        try {
            $groupId = ltrim($ownerId, '-');

            $serverRes = Http::timeout(15)->asForm()->post($this->apiBase . 'photos.getWallUploadServer', [
                'group_id'     => $groupId,
                'access_token' => $this->accessToken,
                'v'            => $this->apiVersion,
            ])->json();

            if (isset($serverRes['error'])) return null;

            $uploadUrl = $serverRes['response']['upload_url'] ?? null;
            if (!$uploadUrl) return null;

            $uploadRes = Http::timeout(60)
                ->attach('photo', file_get_contents($localPath), basename($localPath))
                ->post($uploadUrl)
                ->json();

            if (empty($uploadRes['photo']) || $uploadRes['photo'] === '[]') return null;

            $saveRes = Http::timeout(15)->asForm()->post($this->apiBase . 'photos.saveWallPhoto', [
                'group_id'     => $groupId,
                'photo'        => $uploadRes['photo'],
                'server'       => $uploadRes['server'],
                'hash'         => $uploadRes['hash'],
                'access_token' => $this->accessToken,
                'v'            => $this->apiVersion,
            ])->json();

            $photo = $saveRes['response'][0] ?? null;
            if (!$photo) return null;

            return "photo{$photo['owner_id']}_{$photo['id']}";
        } catch (\Throwable $e) {
            Log::error('[VK] uploadPhoto exception', ['error' => $e->getMessage()]);
            return null;
        }
    }
}
