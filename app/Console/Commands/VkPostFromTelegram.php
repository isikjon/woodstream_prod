<?php

namespace App\Console\Commands;

use App\Models\Blog;
use App\Services\TelegramPostService;
use App\Services\VkPostingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;

class VkPostFromTelegram extends Command
{
    protected $signature = 'vk:post-tg
                            {url : Ссылка на пост в Telegram (https://t.me/channel/123)}
                            {--wall : Также опубликовать на стену сообщества}
                            {--force : Перепостить даже если уже опубликовано}';

    protected $description = 'Перенести конкретный пост из Telegram в VK';

    protected function publicBlogImportEnabled(): bool
    {
        return (bool) config('services.telegram.public_blog_import_enabled', false);
    }

    public function handle(): int
    {
        $url = $this->argument('url');

        // Парсим ссылку: https://t.me/woodstream/613635
        if (!preg_match('#t\.me/([^/]+)/(\d+)#', $url, $m)) {
            $this->error("Неверный формат ссылки. Ожидается: https://t.me/channel/123");
            return self::FAILURE;
        }

        $channel   = $m[1];
        $messageId = (int) $m[2];

        $this->info("📨 Канал: @{$channel}, message_id: {$messageId}");

        $vkService = app(VkPostingService::class);
        if (!$vkService->isConfigured()) {
            $this->error('VK не настроен. Заполните VK_ACCESS_TOKEN и VK_COMMUNITY_ID в .env');
            return self::FAILURE;
        }

        // Ищем пост в БД
        $blog = Blog::where('telegram_message_id', $messageId)->first();

        if ($blog) {
            $this->line("✅ Пост найден в БД (id: {$blog->id}): {$blog->name}");
        } else {
            $this->line("🔍 Пост не найден в БД — импортирую через Bot API...");
            $postService = app(TelegramPostService::class);

            // Сначала пробуем через Bot API (получаем реальные данные поста)
            $blog = $this->importViaApiOrEmbed($postService, $channel, $messageId);

            if (!$blog) {
                $this->error("❌ Не удалось импортировать пост. Попробуйте после того как пост будет переслан в канал боту.");
                return self::FAILURE;
            }
            $this->info("✅ Импортировано: {$blog->name} (id: {$blog->id})");
        }

        // Публикуем в канал VK
        if ($blog->vk_channel_post_id && !$this->option('force')) {
            $this->warn("⚠️  Уже опубликовано в канале VK (post_id: {$blog->vk_channel_post_id}). Используйте --force для повторной публикации.");
        } else {
            if ($this->option('force')) {
                $blog->update(['vk_channel_post_id' => null, 'posted_to_vk_channel_at' => null]);
            }

            $this->line("📡 Публикую в VK-канал...");
            $videoPath = $blog->getAttributes()['video_path'] ?? null;
            $postId = $vkService->postToChannel($blog, $videoPath);

            if ($postId) {
                $this->info("✅ Опубликовано в канале VK! post_id: {$postId}");
                $this->line("   https://vk.com/wall-{$this->getChannelId()}_{$postId}");
            } else {
                $this->error("❌ Не удалось опубликовать в канале VK. Проверьте логи: storage/logs/laravel.log");
            }
        }

        // Стена сообщества (опционально)
        if ($this->option('wall')) {
            if ($blog->vk_wall_post_id && !$this->option('force')) {
                $this->warn("⚠️  Уже на стене VK (post_id: {$blog->vk_wall_post_id}). Используйте --force.");
            } else {
                if ($this->option('force')) {
                    $blog->update(['vk_wall_post_id' => null, 'posted_to_vk_wall_at' => null]);
                }

                $this->line("🧱 Публикую на стену сообщества...");
                $videoPath = $blog->getAttributes()['video_path'] ?? null;
                $wallId = $vkService->postToWall($blog, $videoPath);

                if ($wallId) {
                    $this->info("✅ Опубликовано на стене VK! post_id: {$wallId}");
                } else {
                    $this->error("❌ Не удалось опубликовать на стене VK.");
                }
            }
        }

        return self::SUCCESS;
    }

    protected function importViaApiOrEmbed(TelegramPostService $postService, string $channel, int $messageId): ?Blog
    {
        if (!$this->publicBlogImportEnabled()) {
            $this->warn('Импорт Telegram-постов в таблицу blog отключён. Создание временной blog-записи заблокировано.');
            return null;
        }

        // Пробуем получить пост через forwardMessage → получим channel_post объект
        // Используем getUpdates не подходит для канала, пробуем через embed
        $blog = $postService->importFromEmbed($channel, $messageId);

        if ($blog) {
            return $blog;
        }

        // Fallback: создаём запись только с фото через прямую загрузку с t.me cdn
        $this->line("   Embed не дал результат — пробую прямой импорт фото...");

        try {
            // Пробуем скачать превью поста через telegram cdn
            $imgUrl = "https://t.me/{$channel}/{$messageId}?embed=1&single=1";
            $response = Http::timeout(15)->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (compatible; TelegramBot/1.0)',
            ])->get($imgUrl);

            if (!$response->successful()) {
                return null;
            }

            $html = $response->body();

            // Ищем изображения
            preg_match_all("/background-image:url\('(https:\/\/[^']+)'\)/i", $html, $bgMatches);
            $images = $bgMatches[1] ?? [];

            if (empty($images)) {
                // Ищем og:image
                preg_match('/<meta property="og:image" content="([^"]+)"/i', $html, $ogMatch);
                if (!empty($ogMatch[1])) {
                    $images = [$ogMatch[1]];
                }
            }

            if (empty($images)) {
                $this->warn("   Не найдено изображений в посте");
                return null;
            }

            $this->line("   Найдено изображений: " . count($images));

            $savePath = 'images/uploads/blog';
            $fullDir  = public_path($savePath);
            if (!File::isDirectory($fullDir)) {
                File::makeDirectory($fullDir, 0755, true);
            }

            $mainImage = null;
            foreach ($images as $idx => $imgUrl) {
                try {
                    $imgResponse = Http::timeout(20)->get($imgUrl);
                    if (!$imgResponse->successful()) continue;

                    $ext = 'jpg';
                    $ct  = $imgResponse->header('Content-Type');
                    if (str_contains($ct, 'png')) $ext = 'png';
                    if (str_contains($ct, 'webp')) $ext = 'webp';

                    $filename = "tg_{$messageId}_{$idx}_" . time() . ".{$ext}";
                    File::put("{$fullDir}/{$filename}", $imgResponse->body());

                    if ($idx === 0) {
                        $mainImage = "{$savePath}/{$filename}";
                    }
                } catch (\Exception $e) {
                    Log::warning('VkPostFromTelegram: image download error', ['error' => $e->getMessage()]);
                }
            }

            if (!$mainImage) {
                return null;
            }

            $title = 'Фото от ' . now()->format('d.m.Y');
            $slug  = $postService->generateUniqueSlug($title);

            return Blog::create([
                'name'                => $title,
                'slug'                => $slug,
                'text'                => '',
                'image'               => $mainImage,
                'tags'                => '',
                'type'                => 'article',
                'status'              => 1,
                'order'               => 0,
                'telegram_message_id' => $messageId,
                'telegram_channel_id' => 0,
            ]);
        } catch (\Exception $e) {
            Log::error('VkPostFromTelegram: import error', ['error' => $e->getMessage()]);
            return null;
        }
    }

    protected function getChannelId(): string
    {
        return config('services.vk.channel_id') ?: config('services.vk.community_id', '');
    }
}
