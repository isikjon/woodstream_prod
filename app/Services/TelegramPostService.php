<?php

namespace App\Services;

use App\Models\Blog;
use App\Services\WhatsappPostingService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class TelegramPostService
{
    protected string $botToken;
    protected string $apiBaseUrl;

    public function __construct()
    {
        $this->botToken = (string) (config('services.telegram.post_bot_token') ?: env('TELEGRAM_POST_BOT_TOKEN', ''));
        $apiUrl = rtrim(config('services.telegram.api_url', 'https://api.telegram.org'), '/');
        $this->apiBaseUrl = "{$apiUrl}/bot{$this->botToken}";
    }

    protected function tgApiBase(): string
    {
        return rtrim(config('services.telegram.api_url', 'https://api.telegram.org'), '/');
    }

    public function getBotToken(): string
    {
        return $this->botToken;
    }

    protected function isPublicBlogImportEnabled(): bool
    {
        return (bool) config('services.telegram.public_blog_import_enabled', false);
    }

    public function formatTextForWhatsapp(string $text): string
    {
        $text = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<p>', '</p>'], ["\n", "\n", "\n", "\n"], $text)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/(^|[\\s\\(\\[])@([a-zA-Z0-9_]{3,})\\b/u', '$1https://t.me/$2/', $text);
        return trim($text);
    }

    public function createCollage(array $imagePaths): ?string
    {
        if (count($imagePaths) <= 1) {
            return count($imagePaths) === 1 ? $imagePaths[0] : null;
        }

        try {
            // 1. Загружаем все картинки в память и узнаём РЕАЛЬНЫЕ размеры.
            $sources = [];
            $maxSide = 0;
            foreach ($imagePaths as $path) {
                $fullPath = str_starts_with($path, '/') ? $path : public_path($path);
                if (!file_exists($fullPath)) continue;
                $imgData = @file_get_contents($fullPath);
                if ($imgData === false) continue;
                $src = @imagecreatefromstring($imgData);
                if (!$src) continue;
                $w = imagesx($src);
                $h = imagesy($src);
                if ($w <= 0 || $h <= 0) {
                    imagedestroy($src);
                    continue;
                }
                $sources[] = ['gd' => $src, 'w' => $w, 'h' => $h];
                $maxSide = max($maxSide, $w, $h);
            }

            if (count($sources) <= 1) {
                foreach ($sources as $s) imagedestroy($s['gd']);
                return $imagePaths[0] ?? null;
            }

            // 2. Квадратная ячейка = самая длинная сторона среди всех фото.
            //    Каждая картинка гарантированно помещается 1:1 БЕЗ сжатия.
            //    Если картинка почему-то больше ячейки — делаем zoom-out с сохранением пропорций.
            $cellSize = $maxSide;
            $gap      = 4; // почти без щелей между фотками
            $n        = count($sources);
            $cols = $n <= 2 ? 1 : ($n <= 4 ? 2 : ($n <= 9 ? 3 : (int) ceil(sqrt($n))));
            $rows = (int) ceil($n / $cols);

            $canvasW = $cols * $cellSize + ($cols + 1) * $gap;
            $canvasH = $rows * $cellSize + ($rows + 1) * $gap;

            $collage = imagecreatetruecolor($canvasW, $canvasH);
            // Общий фон — серый нейтральный (редко виден, только если блюр не удался)
            $bg = imagecolorallocate($collage, 20, 20, 20);
            imagefill($collage, 0, 0, $bg);

            foreach ($sources as $idx => $s) {
                $col = $idx % $cols;
                $row = intdiv($idx, $cols);

                // Fit-inside без upscale: если фото ≤ ячейки — 1:1, иначе пропорциональный zoom-out.
                if ($s['w'] <= $cellSize && $s['h'] <= $cellSize) {
                    $drawW = $s['w'];
                    $drawH = $s['h'];
                } else {
                    $ratio = min($cellSize / $s['w'], $cellSize / $s['h']);
                    $drawW = (int) floor($s['w'] * $ratio);
                    $drawH = (int) floor($s['h'] * $ratio);
                }

                $cellX = $gap + $col * ($cellSize + $gap);
                $cellY = $gap + $row * ($cellSize + $gap);

                // ── Блюр-фон под цветовую гамму этой фотки ──
                // Берём саму картинку, масштабируем в cover-режиме (заполняет ячейку с обрезкой),
                // блюрим и кладём в ячейку — так поля никогда не белые, а подстраиваются под фото.
                $blurSmall = @imagecreatetruecolor(120, 120);
                if ($blurSmall) {
                    // cover: берём центральный квадрат минимальной стороны и даунскейлим до 120
                    $sq   = min($s['w'], $s['h']);
                    $sx   = (int) floor(($s['w'] - $sq) / 2);
                    $sy   = (int) floor(($s['h'] - $sq) / 2);
                    imagecopyresampled($blurSmall, $s['gd'], 0, 0, $sx, $sy, 120, 120, $sq, $sq);
                    // мягкий блюр
                    for ($p = 0; $p < 8; $p++) {
                        imagefilter($blurSmall, IMG_FILTER_GAUSSIAN_BLUR);
                    }
                    // лёгкое затемнение чтобы оригинал в центре читался чётче
                    imagefilter($blurSmall, IMG_FILTER_BRIGHTNESS, -15);
                    // апскейлим в ячейку
                    imagecopyresampled($collage, $blurSmall, $cellX, $cellY, 0, 0, $cellSize, $cellSize, 120, 120);
                    imagedestroy($blurSmall);
                }

                $dstX = $cellX + (int) floor(($cellSize - $drawW) / 2);
                $dstY = $cellY + (int) floor(($cellSize - $drawH) / 2);

                if ($drawW === $s['w'] && $drawH === $s['h']) {
                    // Копия без ресэмплинга — качество оригинала сохраняется полностью.
                    imagecopy($collage, $s['gd'], $dstX, $dstY, 0, 0, $s['w'], $s['h']);
                } else {
                    imagecopyresampled($collage, $s['gd'], $dstX, $dstY, 0, 0, $drawW, $drawH, $s['w'], $s['h']);
                }
                imagedestroy($s['gd']);
            }

            $collageName = 'collage_' . time() . '_' . uniqid() . '.jpg';
            $savePath    = 'images/uploads/blog/' . $collageName;
            $targetPath  = public_path($savePath);

            if (!is_dir(dirname($targetPath))) {
                mkdir(dirname($targetPath), 0755, true);
            }

            // quality 95 — визуально «без потерь», для мессенджеров более чем достаточно.
            imagejpeg($collage, $targetPath, 95);
            imagedestroy($collage);

            return $savePath;
        } catch (\Exception $e) {
            Log::error('[TelegramPostService] Collage error: ' . $e->getMessage());
            return $imagePaths[0] ?? null;
        }
    }

    public function handleChannelPost(array $post): ?Blog
    {
        $messageId = $post['message_id'] ?? null;
        $channelId = $post['chat']['id'] ?? null;
        if (!$messageId || !$channelId) return null;

        $existing = Blog::where('telegram_channel_id', $channelId)->where('telegram_message_id', $messageId)->first();
        if ($existing) return $existing;

        if (!$this->isPublicBlogImportEnabled()) {
            Log::warning('[TelegramPostService] Telegram -> public blog import blocked', [
                'channel_id' => $channelId,
                'message_id' => $messageId,
            ]);
            return null;
        }

        return $this->createBlogFromPost($post, $channelId, $messageId, $post['media_group_id'] ?? null);
    }

    public function isProductPost(string $text): bool
    {
        if (empty(trim($text))) return false;
        $hasArticle = (bool) preg_match('/(?:Арт|Артикул)[-–—:\s]*[А-ЯЁA-Z0-9]{2,}/ui', $text);
        $hasPrice = (bool) preg_match('/\d[\d\s]*\s*[₽руб]|цена\s*:/ui', $text);
        return ($hasArticle && $hasPrice);
    }

    protected function createBlogFromPost(array $post, int $channelId, int $messageId, ?string $mediaGroupId = null): ?Blog
    {
        if (!$this->isPublicBlogImportEnabled()) {
            Log::warning('[TelegramPostService] createBlogFromPost blocked by configuration', [
                'channel_id' => $channelId,
                'message_id' => $messageId,
                'media_group_id' => $mediaGroupId,
            ]);
            return null;
        }

        $text = $post['text'] ?? $post['caption'] ?? '';
        $entities = $post['entities'] ?? $post['caption_entities'] ?? [];

        // Фильтр товарных постов отключён по требованию — переносим всё.
        // if ($this->isProductPost($text)) return null;

        $mediaLabel = isset($post['video']) ? 'Видео' : (isset($post['photo']) ? 'Фото' : 'Запись');
        $title = !empty(trim($text)) ? $this->extractTitle($text) : "{$mediaLabel} от " . now()->format('d.m.Y');
        $htmlContent = !empty(trim($text)) ? $this->parseContent($text, $entities) : '';
        $slug = $this->generateUniqueSlug($title);

        $imagePath = null;
        if (isset($post['photo'])) {
            $imagePath = $this->downloadPhoto($post['photo'], $channelId, $messageId);
        }
        
        $videoPath = isset($post['video']) ? $this->downloadVideo($post['video'], $channelId, $messageId) : null;

        try {
            $blog = Blog::create([
                'name' => $title,
                'slug' => $slug,
                'text' => $htmlContent,
                'image' => $imagePath,
                'status' => 1,
                'telegram_message_id' => $messageId,
                'telegram_channel_id' => $channelId,
                'telegram_media_group_id' => $mediaGroupId,
                'video_path' => $videoPath,
            ]);

            return $blog;
        } catch (\Exception $e) {
            Log::error('TG Post create error: ' . $e->getMessage());
            return null;
        }
    }

    public function handleChannelPostVkOnly(array $post): void
    {
        $messageId = $post['message_id'] ?? null;
        $channelId = $post['chat']['id'] ?? null;
        if (!$messageId || !$channelId) return;

        $waService = app(WhatsappPostingService::class);
        if (!$waService->isConfigured()) return;

        $mediaGroupId = $post['media_group_id'] ?? null;

        // ВАЖНО: SAPI cgi-fcgi не имеет fastcgi_finish_request(), поэтому defer()
        // блокирует ответ webhook'у до завершения всех callback'ов. Это приводит
        // к Connection timed out у Telegram и застреванию апдейтов. Поэтому
        // вместо defer() мы форкаем реально детач-процесс через exec + '&'.

        if ($mediaGroupId) {
            $cacheKey    = "tg_mg_vkonly_{$mediaGroupId}";
            $lastSeenKey = "tg_mg_vkonly_{$mediaGroupId}_last_seen";
            $lockKey     = "tg_mg_vkonly_{$mediaGroupId}_atomic";

            // Атомарно: добавляем пост в кеш + обновляем метку "последнего поступления".
            // Лок защищает от параллельной read-modify-write гонки (несколько FPM-воркеров
            // обрабатывают разные фото альбома одновременно).
            try {
                Cache::lock($lockKey, 10)->block(5, function () use ($cacheKey, $lastSeenKey, $post) {
                    $groupData   = Cache::get($cacheKey, []);
                    $groupData[] = $post;
                    Cache::put($cacheKey, $groupData, now()->addMinutes(10));
                    Cache::put($lastSeenKey, microtime(true), now()->addMinutes(10));
                });
            } catch (\Throwable $e) {
                Log::warning('[handleChannelPostVkOnly] Cache lock failed, fallback: ' . $e->getMessage());
                $groupData   = Cache::get($cacheKey, []);
                $groupData[] = $post;
                Cache::put($cacheKey, $groupData, now()->addMinutes(10));
                Cache::put($lastSeenKey, microtime(true), now()->addMinutes(10));
            }

            // Форкаем детач-процесс: curl вызовет internal endpoint, который сам
            // продебаунсит и обработает группу. Множественные вызовы не страшны —
            // endpoint держит свой лок и пропустит уже обработанные группы.
            $secret      = md5($mediaGroupId . env('APP_KEY', 'woodstream'));
            $internalUrl = url("/api/internal/vkonly-mg/{$mediaGroupId}/{$secret}");
            $this->spawnDetached("curl -s -m 240 " . escapeshellarg($internalUrl));
            return;
        }

        // Одиночный пост (без media_group): всю работу тоже делаем в детач-процессе.
        $secret    = md5("single_{$channelId}_{$messageId}_" . env('APP_KEY', 'woodstream'));
        $singleUrl = url("/api/internal/vkonly-single/{$channelId}/{$messageId}/{$secret}");

        $postCacheKey = "tg_single_post_{$channelId}_{$messageId}";
        Cache::put($postCacheKey, $post, now()->addMinutes(10));

        $this->spawnDetached("curl -s -m 240 " . escapeshellarg($singleUrl));
    }

    /**
     * Запускает shell-команду в фоне так, чтобы текущий PHP-процесс её не ждал.
     * Критично именно для SAPI без fastcgi_finish_request(): без этого detach
     * ответ webhook'у не уйдёт, пока работа не закончится.
     */
    protected function spawnDetached(string $cmd): void
    {
        try {
            // Closing stdin/stdout/stderr + trailing '&' = полностью отвязанный процесс.
            @exec($cmd . ' > /dev/null 2>&1 < /dev/null &');
        } catch (\Throwable $e) {
            Log::error('[spawnDetached] Failed: ' . $e->getMessage());
        }
    }

    protected function crosspostToVk(Blog $blog, ?string $videoPath = null): void
    {
        // Disabled
    }

    protected function crosspostToWhatsapp(Blog $blog, ?string $videoPath = null): void
    {
        $wa = app(WhatsappPostingService::class);
        if (!$wa->isConfigured()) return;

        $text = $this->formatTextForWhatsapp($blog->text);
        $images = $blog->image ? [$blog->image] : [];
        $videos = $videoPath ? [$videoPath] : [];

        $wa->postToGroup($text, $images, $videos);
    }

    public function extractTitle(string $text): string
    {
        $firstLine = strtok(trim(strip_tags($text)), "\n");
        return mb_substr(preg_replace('/#\S+\s*/', '', $firstLine) ?: 'Запись от ' . now()->format('d.m.Y'), 0, 255);
    }

    public function parseContent(string $text, array $entities): string
    {
        return '<p>' . nl2br(htmlspecialchars($text)) . '</p>';
    }

    public function extractHashtags(string $text, array $entities): string
    {
        preg_match_all('/#(\\S+)/', $text, $matches);
        return implode(', ', array_unique($matches[1] ?? []));
    }

    public function downloadPhoto(array $photoSizes, int $channelId, int $messageId): ?string
    {
        $photo = end($photoSizes);
        $fileId = $photo['file_id'] ?? null;
        if (!$fileId) return null;

        try {
            $apiBase = $this->tgApiBase();
            $response = Http::get("{$apiBase}/bot{$this->botToken}/getFile", ['file_id' => $fileId]);
            if (!$response->successful()) return null;

            $filePath = $response->json('result.file_path');
            if (!$filePath) return null;

            $imageResponse = Http::get("{$apiBase}/file/bot{$this->botToken}/{$filePath}");
            if (!$imageResponse->successful()) return null;

            $filename = "tg_{$messageId}_" . time() . ".jpg";
            $savePath = "images/uploads/blog";
            $fullDir = public_path($savePath);
            
            if (!is_dir($fullDir)) mkdir($fullDir, 0755, true);
            
            $content = $imageResponse->body();
            if (empty($content)) return null;

            file_put_contents($fullDir . "/" . $filename, $content);
            
            return "{$savePath}/{$filename}";
        } catch (\Exception $e) { 
            return null; 
        }
    }

    public function downloadVideo(array $videoData, int $channelId, int $messageId): ?string
    {
        $fileId = $videoData['file_id'] ?? null;
        if (!$fileId) return null;

        try {
            $apiBase = $this->tgApiBase();
            $response = Http::get("{$apiBase}/bot{$this->botToken}/getFile", ['file_id' => $fileId]);
            if (!$response->successful()) return null;

            $filePath = $response->json('result.file_path');
            if (!$filePath) return null;

            $videoResponse = Http::timeout(120)->get("{$apiBase}/file/bot{$this->botToken}/{$filePath}");
            if (!$videoResponse->successful()) return null;

            $filename = "tg_video_{$messageId}_" . time() . ".mp4";
            $savePath = "images/uploads/blog";
            $fullDir = public_path($savePath);

            if (!is_dir($fullDir)) mkdir($fullDir, 0755, true);

            file_put_contents($fullDir . "/" . $filename, $videoResponse->body());

            return "{$savePath}/{$filename}";
        } catch (\Exception $e) { 
            return null; 
        }
    }

    public function generateUniqueSlug(string $title): string
    {
        $slug = \Illuminate\Support\Str::slug($title) ?: 'tg-post-' . time();
        $original = $slug; $counter = 1;
        while (Blog::where('slug', $slug)->exists()) { $slug = $original . '-' . $counter; $counter++; }
        return $slug;
    }

    public function fetchPublicPostData(string $channel, int $messageId): array
    {
        $channel = ltrim($channel, '@');
        $url = "https://t.me/s/{$channel}/{$messageId}";

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            ])->timeout(30)->get($url);

            if (!$response->successful()) {
                return ['text_html' => '', 'text_plain' => '', 'image_urls' => []];
            }

            $html = $response->body();
            $messageBlock = '';
            $postUrlPart = "/{$channel}/{$messageId}";

            if (str_contains($html, 'tgme_widget_message_wrap')) {
                $blocks = explode('tgme_widget_message_wrap', $html);
                foreach ($blocks as $block) {
                    if (str_contains($block, $postUrlPart)) {
                        $messageBlock = $block;
                        break;
                    }
                }
            }

            $searchIn = !empty($messageBlock) ? $messageBlock : $html;
            $searchIn = preg_replace('/<div class="tgme_widget_message_user[^>]*>.*?<\/div>/s', '', $searchIn);

            $images = [];
            if (preg_match_all('/background-image:url\(\'([^\']+)\'\)/i', $searchIn, $bgMatches)) {
                $images = array_merge($images, $bgMatches[1]);
            }
            if (preg_match_all('/(https:\/\/(?:cdn\d+\.cdn-telegram\.org|cdn\d+\.telesco\.pe)\/file\/[^\'"]+)/i', $searchIn, $imgMatches)) {
                $images = array_merge($images, $imgMatches[1]);
            }
            if (empty($images) && preg_match('/<meta property="og:image" content="([^"]+)"/i', $html, $ogMatch)) {
                $images[] = $ogMatch[1];
            }

            $textHtml = '';
            if (preg_match('/<div class="tgme_widget_message_text[^>]*>(.*?)<\/div>/s', $searchIn, $matches)) {
                $textHtml = $matches[1];
            }

            $textPlain = trim(html_entity_decode(
                strip_tags(str_replace(['<br/>', '<br>', '<p>', '</p>'], ["\n", "\n", "\n", "\n"], $textHtml)),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            ));

            return [
                'text_html' => $textHtml,
                'text_plain' => $textPlain,
                'image_urls' => array_values(array_unique(array_filter($images))),
            ];
        } catch (\Throwable $e) {
            Log::error('[TelegramPostService] fetchPublicPostData error: ' . $e->getMessage(), [
                'channel' => $channel,
                'message_id' => $messageId,
            ]);
            return ['text_html' => '', 'text_plain' => '', 'image_urls' => []];
        }
    }

    public function downloadExternalImages(array $imageUrls, int $messageId): array
    {
        $imageUrls = array_values(array_unique(array_filter($imageUrls)));
        if (empty($imageUrls)) {
            return [];
        }

        $savePath = 'images/uploads/blog';
        $fullDir = public_path($savePath);
        if (!is_dir($fullDir)) {
            mkdir($fullDir, 0755, true);
        }

        $localImages = [];
        foreach ($imageUrls as $idx => $imgUrl) {
            $ch = curl_init($imgUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
            curl_setopt($ch, CURLOPT_REFERER, 'https://t.me/');
            $imgData = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode !== 200 || empty($imgData)) {
                continue;
            }

            if (str_contains(substr($imgData, 0, 200), '<html')) {
                continue;
            }

            $filename = "tg_ext_{$messageId}_{$idx}_" . time() . ".jpg";
            $fullLocalPath = $fullDir . "/" . $filename;
            if (!file_put_contents($fullLocalPath, $imgData)) {
                continue;
            }

            if (filesize($fullLocalPath) > 1000) {
                $localImages[] = "{$savePath}/{$filename}";
            } else {
                @unlink($fullLocalPath);
            }
        }

        return array_values(array_unique($localImages));
    }

    public function importFromEmbed(string $channel, int $messageId): ?Blog
    {
        $blogModel = new Blog();
        $blogModel->setConnection(config('database.default') === 'sqlite_test' ? 'sqlite_test' : 'production');
        $blog = $blogModel->where('telegram_message_id', $messageId)->first();

        if (!$this->isPublicBlogImportEnabled()) {
            Log::warning('[TelegramPostService] importFromEmbed blocked by configuration', [
                'channel' => $channel,
                'message_id' => $messageId,
            ]);
            return $blog;
        }

        $url = "https://t.me/s/{$channel}/{$messageId}";
        $response = Http::withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        ])->timeout(30)->get($url);

        if (!$response->successful()) return $blog;
        $html = $response->body();

        // 1. Изолируем блок ТОЛЬКО этого сообщения
        $messageBlock = '';
        $postUrlPart = "/{$channel}/{$messageId}";
        
        if (str_contains($html, 'tgme_widget_message_wrap')) {
            $blocks = explode('tgme_widget_message_wrap', $html);
            foreach ($blocks as $block) {
                if (str_contains($block, $postUrlPart)) {
                    $messageBlock = $block;
                    break;
                }
            }
        }

        $searchIn = !empty($messageBlock) ? $messageBlock : $html;

        // Убираем блок аватарки пользователя, чтобы не скачивать логотип канала в коллаж
        $searchIn = preg_replace('/<div class="tgme_widget_message_user[^>]*>.*?<\/div>/s', '', $searchIn);

        // 2. Ищем ссылки на картинки в изолированном блоке
        $images = [];
        
        // Сначала пробуем вытащить из background-image (для альбомов)
        if (preg_match_all('/background-image:url\(\'([^\']+)\'\)/i', $searchIn, $bgMatches)) {
            $images = array_merge($images, $bgMatches[1]);
        }
        
        // Если ничего не нашли, пробуем og:image (для одиночных постов)
        if (empty($images) && preg_match('/<meta property="og:image" content="([^"]+)"/i', $html, $ogMatch)) {
            // Но только если в основном HTML нет других постов или это единственный og:image
            $images[] = $ogMatch[1];
        }

        // Также проверяем прямые ссылки на cdn-telegram.org или telesco.pe
        if (preg_match_all('/(https:\/\/(?:cdn\d+\.cdn-telegram\.org|cdn\d+\.telesco\.pe)\/file\/[^\'"]+)/i', $searchIn, $imgMatches)) {
            $images = array_merge($images, $imgMatches[1]);
        }

        $images = array_unique($images);

        if (empty($images)) return $blog;

        $text = '';
        if (preg_match('/<div class="tgme_widget_message_text[^>]*>(.*?)<\/div>/s', $searchIn, $matches)) {
            $text = $matches[1];
        }

        $cleanText = strip_tags(str_replace(['<br/>', '<br>'], "\n", $text));
        $title = mb_substr($cleanText, 0, 100) ?: "Запись #{$messageId}";

        $savePath = 'images/uploads/blog';
        $fullDir = public_path($savePath);
        if (!is_dir($fullDir)) mkdir($fullDir, 0755, true);

        $localImages = [];
        foreach ($images as $idx => $imgUrl) {
            $ch = curl_init($imgUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
            curl_setopt($ch, CURLOPT_REFERER, 'https://t.me/');
            $imgData = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200 && !empty($imgData)) {
                if (str_contains(substr($imgData, 0, 200), '<html')) continue;

                $filename = "tg_{$messageId}_{$idx}_" . time() . ".jpg";
                $fullLocalPath = $fullDir . "/" . $filename;
                
                if (file_put_contents($fullLocalPath, $imgData)) {
                    if (filesize($fullLocalPath) > 1000) {
                        $localImages[] = "{$savePath}/{$filename}";
                    } else {
                        @unlink($fullLocalPath);
                    }
                }
            }
        }

        $finalImage = $localImages[0] ?? null;
        if (count($localImages) > 1) {
            $collage = $this->createCollage($localImages);
            if ($collage) {
                $finalImage = $collage;
            }
        }

        $finalText = $text;
        if (!$blog) {
            $blog = new Blog();
            $blog->setConnection(config('database.default') === 'sqlite_test' ? 'sqlite_test' : 'production');
            $blog->fill([
                'name' => $title,
                'slug' => \Illuminate\Support\Str::slug($title) . '-' . time(),
                'text' => $finalText,
                'image' => $finalImage,
                'status' => 1,
                'telegram_message_id' => $messageId,
            ]);
            $blog->save();
        } else {
            $blog->update([
                'name' => $title,
                'text' => $finalText,
                'image' => $finalImage
            ]);
        }

        // Кросспостинг
        $this->crosspostToWhatsapp($blog);

        return $blog;
    }
}
