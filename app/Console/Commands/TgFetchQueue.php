<?php

namespace App\Console\Commands;

use App\Services\TgQueueService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Забирает посты из Telegram-канала в локальную очередь для публикации в VK.
 *
 * Использует два метода:
 *  1. Bot API getUpdates (если webhook отключён для TELEGRAM_POST_BOT_TOKEN)
 *  2. Scraping t.me/s/{channel} (всегда доступен для публичных каналов)
 *
 * Примеры:
 *   php artisan tg:fetch-queue
 *   php artisan tg:fetch-queue --channel=woodstream --limit=30
 *   php artisan tg:fetch-queue --channel=woodstream --from=614000 --to=614050
 *   php artisan tg:fetch-queue --method=api   (Bot API)
 *   php artisan tg:fetch-queue --method=scrape (HTML scraping)
 */
class TgFetchQueue extends Command
{
    protected $signature = 'tg:fetch-queue
                            {--channel=woodstream : Username канала без @}
                            {--limit=20           : Максимум постов за раз}
                            {--from=              : Начиная с message_id}
                            {--to=                : До message_id (включительно)}
                            {--method=auto        : Метод: auto|api|scrape}';

    protected $description = 'Забрать посты из Telegram-канала в локальную очередь для VK-постинга';

    protected TgQueueService $queue;
    protected string $botToken;
    protected string $apiBase;

    public function handle(): int
    {
        $this->queue    = app(TgQueueService::class);
        $this->botToken = config('services.telegram.post_bot_token')
            ?: env('TELEGRAM_POST_BOT_TOKEN', '');
        $apiUrl = rtrim(config('services.telegram.api_url', 'https://api.telegram.org'), '/');
        $this->apiBase  = "{$apiUrl}/bot{$this->botToken}";

        $channel = $this->option('channel');
        $limit   = (int) $this->option('limit');
        $method  = $this->option('method');

        $this->info("📥 Загружаю посты из @{$channel} (лимит: {$limit}, метод: {$method})");

        $added = 0;

        if ($method === 'api' || ($method === 'auto' && !$this->hasWebhookConflict())) {
            $added = $this->fetchViaApi($channel, $limit);
        } else {
            $added = $this->fetchViaScrape($channel, $limit);
        }

        $this->info("✅ Добавлено в очередь: {$added} постов");
        $pending = count($this->queue->getPendingPosts());
        $this->info("📋 Всего ожидает публикации: {$pending}");

        return self::SUCCESS;
    }

    // ─── Bot API getUpdates ───────────────────────────────────────────────────

    protected function fetchViaApi(string $channel, int $limit): int
    {
        $this->line("  ↳ Метод: Bot API getUpdates");

        $offsetFile = storage_path('app/tg-queue/.api_offset');
        $offset     = file_exists($offsetFile) ? (int) file_get_contents($offsetFile) : 0;

        try {
            $response = Http::timeout(30)->post("{$this->apiBase}/getUpdates", [
                'offset'          => $offset > 0 ? $offset : null,
                'limit'           => $limit,
                'timeout'         => 0,
                'allowed_updates' => ['channel_post'],
            ]);

            if (!$response->successful()) {
                $this->warn("  Bot API вернул ошибку: " . $response->body());
                $this->line("  Переключаюсь на HTML scraping...");
                return $this->fetchViaScrape($channel, $limit);
            }

            $updates = $response->json('result') ?? [];

            if (empty($updates)) {
                $this->line("  Новых обновлений нет");
                return 0;
            }

            $added    = 0;
            $lastId   = $offset;
            $mediaGroups = []; // media_group_id => [posts]

            foreach ($updates as $update) {
                $lastId = max($lastId, $update['update_id'] + 1);
                $post   = $update['channel_post'] ?? null;

                if (!$post) continue;

                $text  = $post['text'] ?? $post['caption'] ?? '';
                $msgId = $post['message_id'];

                $this->line("  📨 message_id={$msgId}: " . mb_substr($text, 0, 60));

                // Медиагруппа — собираем всё перед сохранением
                $mgId = $post['media_group_id'] ?? null;
                if ($mgId) {
                    if (!isset($mediaGroups[$mgId])) {
                        $mediaGroups[$mgId] = ['posts' => [], 'text' => $text];
                    }
                    $mediaGroups[$mgId]['posts'][] = $post;
                    if (!empty($text)) $mediaGroups[$mgId]['text'] = $text;
                    continue;
                }

                // Одиночный пост
                $images = [];
                if (isset($post['photo'])) {
                    $tmpId = 'tg_' . $channel . '_' . $msgId . '_' . time();
                    $img   = $this->queue->downloadTelegramPhoto($post['photo'], $tmpId, 0);
                    if ($img) $images[] = $img;
                }

                $result = $this->queue->addPostDirect($msgId, $channel, $text, $images, $tmpId);
                if ($result) $added++;
            }

            // Обрабатываем собранные медиагруппы
            foreach ($mediaGroups as $mgId => $mg) {
                $allImages = [];
                $firstMsgId = $mg['posts'][0]['message_id'];
                $tmpId = 'tg_' . $channel . '_' . $firstMsgId . '_' . time();

                foreach ($mg['posts'] as $idx => $p) {
                    if (isset($p['photo'])) {
                        $img = $this->queue->downloadTelegramPhoto($p['photo'], $tmpId, $idx);
                        if ($img) $allImages[] = $img;
                    }
                }

                $result = $this->queue->addPostDirect($firstMsgId, $channel, $mg['text'], $allImages, $tmpId);
                if ($result) $added++;
            }

            // Сохраняем offset
            file_put_contents($offsetFile, $lastId);

            return $added;
        } catch (\Exception $e) {
            $this->error("  Bot API ошибка: " . $e->getMessage());
            Log::error('[TgFetchQueue] Bot API error', ['error' => $e->getMessage()]);
            return $this->fetchViaScrape($channel, $limit);
        }
    }

    // ─── HTML Scraping t.me/s/{channel} ──────────────────────────────────────

    protected function fetchViaScrape(string $channel, int $limit): int
    {
        $this->line("  ↳ Метод: HTML scraping t.me/s/{$channel}");

        $from = $this->option('from') ? (int) $this->option('from') : null;
        $to   = $this->option('to')   ? (int) $this->option('to')   : null;

        $added      = 0;
        $beforeId   = $to ? $to + 1 : null;
        $fetched    = 0;
        $seenPages  = [];

        while ($fetched < $limit) {
            $url = "https://t.me/s/{$channel}";
            if ($beforeId) $url .= "?before={$beforeId}";

            $this->line("  → Загружаю: {$url}");

            try {
                $resp = Http::timeout(20)->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
                ])->get($url);

                if (!$resp->successful()) {
                    $this->error("  HTTP " . $resp->status());
                    break;
                }

                $posts = $this->parseChannelPage($resp->body(), $channel);

                if (empty($posts)) {
                    $this->line("  Постов не найдено");
                    break;
                }

                // Фильтрация по диапазону
                if ($from) {
                    $posts = array_filter($posts, fn($p) => $p['message_id'] >= $from);
                }

                // Сортируем по убыванию ID (свежее = первее)
                usort($posts, fn($a, $b) => $b['message_id'] - $a['message_id']);

                $pageSignature = implode(',', array_map(fn ($post) => $post['message_id'], $posts));
                if (isset($seenPages[$pageSignature])) {
                    $this->line("  Страница повторилась, останавливаю пагинацию");
                    break;
                }
                $seenPages[$pageSignature] = true;

                $minId = PHP_INT_MAX;
                foreach ($posts as $post) {
                    if ($fetched >= $limit) break;

                    $this->line("    📨 message_id={$post['message_id']}: " . mb_substr($post['text'], 0, 60));

                    // Скачиваем изображения
                    $images = [];
                    foreach ($post['photo_urls'] as $idx => $photoUrl) {
                        $tmpId = 'tg_' . $channel . '_' . $post['message_id'] . '_' . time();
                        $img   = $this->queue->downloadImage($photoUrl, $tmpId, $idx);
                        if ($img) $images[] = $img;
                    }

                    $result = $this->queue->addPostDirect(
                        $post['message_id'],
                        $channel,
                        $post['text'],
                        $images,
                        $tmpId
                    );

                    if ($result) $added++;
                    $fetched++;
                    $minId = min($minId, $post['message_id']);
                }

                // Если дошли до from — стоп
                if ($from && $minId <= $from) break;
                if ($minId === PHP_INT_MAX) {
                    $this->line("  Не удалось вычислить следующий before, останавливаю пагинацию");
                    break;
                }

                $beforeId = $minId;
                sleep(1); // вежливый парсинг

            } catch (\Exception $e) {
                $this->error("  Scraping ошибка: " . $e->getMessage());
                Log::error('[TgFetchQueue] Scraping error', ['error' => $e->getMessage()]);
                break;
            }
        }

        return $added;
    }

    // ─── Парсинг HTML страницы канала ─────────────────────────────────────────

    protected function parseChannelPage(string $html, string $channel): array
    {
        $posts = [];

        // Находим все блоки постов
        preg_match_all(
            '/<div class="tgme_widget_message[^"]*"[^>]*data-post="([^"]+)"[^>]*>(.*?)<\/div>\s*<\/div>\s*<\/div>/s',
            $html,
            $blocks,
            PREG_SET_ORDER
        );

        foreach ($blocks as $block) {
            $postRef = $block[1]; // channel/123
            $content = $block[2];

            // Извлекаем message_id
            if (!preg_match('/\/(\d+)$/', $postRef, $idMatch)) continue;
            $msgId = (int) $idMatch[1];

            // Извлекаем текст (убираем теги, декодируем HTML entities)
            $text = '';
            if (preg_match('/<div class="tgme_widget_message_text[^"]*"[^>]*>(.*?)<\/div>/s', $content, $textMatch)) {
                $raw  = $textMatch[1];
                $raw  = preg_replace('/<br\s*\/?>/i', "\n", $raw);
                $text = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $text = trim($text);
            }

            // Извлекаем фото (background-image: url('...'))
            preg_match_all(
                "/background-image:url\('(https:\/\/cdn[^']+)'\)/i",
                $content,
                $photoMatches
            );
            $photoUrls = array_unique($photoMatches[1] ?? []);

            // og:image как fallback если нет background-image
            if (empty($photoUrls) && preg_match('/data-img="([^"]+)"/', $content, $imgMatch)) {
                $photoUrls = [$imgMatch[1]];
            }

            if (empty($photoUrls) && empty($text)) continue;

            $posts[] = [
                'message_id' => $msgId,
                'text'       => $text,
                'photo_urls' => array_values($photoUrls),
                'tg_url'     => "https://t.me/{$channel}/{$msgId}",
            ];
        }

        return $posts;
    }

    // ─── Проверка конфликта webhook ───────────────────────────────────────────

    protected function hasWebhookConflict(): bool
    {
        try {
            $resp = Http::timeout(5)->get("{$this->apiBase}/getWebhookInfo");
            $url  = $resp->json('result.url') ?? '';
            return !empty($url);
        } catch (\Exception $e) {
            return true; // Считаем что есть
        }
    }
}
