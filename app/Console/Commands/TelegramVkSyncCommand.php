<?php

namespace App\Console\Commands;

use App\Services\TelegramVkPublicationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramVkSyncCommand extends Command
{
    protected $signature = 'tgvk:sync
                            {--channel=woodstream : Username канала без @}
                            {--limit=20 : Максимум постов за раз}
                            {--method=auto : Метод: auto|api|scrape}';

    protected $description = 'Подтянуть посты Telegram в SQLite-реестр публикаций';

    protected string $botToken;
    protected string $apiBase;

    public function handle(TelegramVkPublicationService $service): int
    {
        $this->botToken = config('services.telegram.post_bot_token')
            ?: env('TELEGRAM_POST_BOT_TOKEN', '');
        $apiUrl = rtrim(config('services.telegram.api_url', 'https://api.telegram.org'), '/');
        $this->apiBase = "{$apiUrl}/bot{$this->botToken}";

        $channel = (string) $this->option('channel');
        $limit = (int) $this->option('limit');
        $method = (string) $this->option('method');

        $this->info("📥 Синхронизация @{$channel} (лимит: {$limit}, метод: {$method})");

        $processed = 0;
        if ($method === 'api' || ($method === 'auto' && !$this->hasWebhookConflict())) {
            $processed = $this->fetchViaApi($service, $channel, $limit);
        } else {
            $processed = $this->fetchViaScrape($service, $channel, $limit);
        }

        $this->info("✅ Обработано постов: {$processed}");

        return self::SUCCESS;
    }

    protected function fetchViaApi(TelegramVkPublicationService $service, string $channel, int $limit): int
    {
        if (empty($this->botToken)) {
            $this->warn('Bot token не настроен, переключаюсь на scraping.');
            return $this->fetchViaScrape($service, $channel, $limit);
        }

        $offsetFile = storage_path('app/tgvk.api_offset');
        $offset = file_exists($offsetFile) ? (int) file_get_contents($offsetFile) : 0;

        try {
            $response = Http::timeout(30)->post("{$this->apiBase}/getUpdates", [
                'offset' => $offset > 0 ? $offset : null,
                'limit' => $limit,
                'timeout' => 0,
                'allowed_updates' => ['channel_post'],
            ]);

            if (!$response->successful()) {
                $this->warn('Bot API недоступен, переключаюсь на scraping.');
                return $this->fetchViaScrape($service, $channel, $limit);
            }

            $updates = $response->json('result') ?? [];
            if (empty($updates)) {
                $this->line('Новых апдейтов нет.');
                return 0;
            }

            $processed = 0;
            $lastOffset = $offset;
            foreach ($updates as $update) {
                $lastOffset = max($lastOffset, (int) $update['update_id'] + 1);
                $post = $update['channel_post'] ?? null;
                if (!$post) {
                    continue;
                }

                $service->ingestFromChannelPost($post, $channel, 'api');
                $processed++;
            }

            file_put_contents($offsetFile, (string) $lastOffset);

            return $processed;
        } catch (\Throwable $e) {
            Log::error('[tgvk:sync] API error', ['error' => $e->getMessage()]);
            $this->warn('Bot API завершился с ошибкой, переключаюсь на scraping.');

            return $this->fetchViaScrape($service, $channel, $limit);
        }
    }

    protected function fetchViaScrape(TelegramVkPublicationService $service, string $channel, int $limit): int
    {
        try {
            $response = Http::timeout(20)->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
            ])->get("https://t.me/s/{$channel}");

            if (!$response->successful()) {
                $this->error('Не удалось загрузить публичную страницу канала.');
                return 0;
            }

            $posts = array_slice($this->parseChannelPage($response->body(), $channel), 0, $limit);
            $processed = 0;

            foreach ($posts as $post) {
                $service->ingestFromScrapedPost($post, $channel, 'scrape');
                $processed++;
            }

            return $processed;
        } catch (\Throwable $e) {
            Log::error('[tgvk:sync] scrape error', ['error' => $e->getMessage()]);
            $this->error('Scraping завершился с ошибкой: ' . $e->getMessage());

            return 0;
        }
    }

    protected function parseChannelPage(string $html, string $channel): array
    {
        $posts = [];

        preg_match_all(
            '/<div class="tgme_widget_message[^"]*"[^>]*data-post="([^"]+)"[^>]*>(.*?)<\/div>\s*<\/div>\s*<\/div>/s',
            $html,
            $blocks,
            PREG_SET_ORDER
        );

        foreach ($blocks as $block) {
            $postRef = $block[1];
            $content = $block[2];

            if (!preg_match('/\/(\d+)$/', $postRef, $idMatch)) {
                continue;
            }

            $messageId = (int) $idMatch[1];
            $text = '';
            if (preg_match('/<div class="tgme_widget_message_text[^"]*"[^>]*>(.*?)<\/div>/s', $content, $textMatch)) {
                $raw = preg_replace('/<br\s*\/?>/i', "\n", $textMatch[1]);
                $text = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $text = trim($text);
            }

            preg_match_all("/background-image:url\('(https:\/\/cdn[^']+)'\)/i", $content, $photoMatches);
            $photoUrls = array_values(array_unique($photoMatches[1] ?? []));

            if (empty($photoUrls) && preg_match('/data-img="([^"]+)"/', $content, $imgMatch)) {
                $photoUrls = [$imgMatch[1]];
            }

            if (empty($photoUrls) && $text === '') {
                continue;
            }

            $posts[] = [
                'message_id' => $messageId,
                'text' => $text,
                'photo_urls' => $photoUrls,
                'tg_url' => "https://t.me/{$channel}/{$messageId}",
            ];
        }

        usort($posts, fn ($a, $b) => $b['message_id'] <=> $a['message_id']);

        return $posts;
    }

    protected function hasWebhookConflict(): bool
    {
        if (empty($this->botToken)) {
            return true;
        }

        try {
            $response = Http::timeout(5)->get("{$this->apiBase}/getWebhookInfo");
            $url = $response->json('result.url') ?? '';

            return !empty($url);
        } catch (\Throwable $e) {
            return true;
        }
    }
}
