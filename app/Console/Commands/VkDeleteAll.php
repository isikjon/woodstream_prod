<?php

namespace App\Console\Commands;

use App\Models\Blog;
use App\Services\VkPostingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VkDeleteAll extends Command
{
    protected $signature = 'vk:delete-all
                            {--channel : Удалить посты из канала (по умолчанию)}
                            {--wall    : Удалить посты со стены сообщества}
                            {--both    : Удалить и из канала, и со стены}
                            {--force   : Не спрашивать подтверждение}';

    protected $description = 'Удалить все опубликованные посты из VK и сбросить флаги в БД';

    protected string $accessToken;
    protected string $apiVersion;
    protected string $apiBase = 'https://api.vk.com/method/';

    public function handle(): int
    {
        $vkService = app(VkPostingService::class);

        if (!$vkService->isConfigured()) {
            $this->error('VK не настроен. Заполните VK_ACCESS_TOKEN и VK_COMMUNITY_ID в .env');
            return self::FAILURE;
        }

        $this->accessToken = config('services.vk.access_token');
        $this->apiVersion  = config('services.vk.api_version', '5.199');
        $channelId         = config('services.vk.channel_id') ?: config('services.vk.community_id');
        $communityId       = config('services.vk.community_id');

        $doChannel = $this->option('channel') || $this->option('both') || (!$this->option('wall'));
        $doWall    = $this->option('wall')    || $this->option('both');

        $targets = [];
        if ($doChannel) $targets[] = "канал (id: {$channelId})";
        if ($doWall)    $targets[] = "стена сообщества (id: {$communityId})";

        $this->warn('Будут удалены ВСЕ посты из: ' . implode(', ', $targets));
        $this->warn('Флаги vk_channel_post_id / vk_wall_post_id в БД будут сброшены.');

        if (!$this->option('force')) {
            if (!$this->confirm('Продолжить?', false)) {
                $this->info('Отменено.');
                return self::SUCCESS;
            }
        }

        $totalDeleted = 0;
        $totalFailed  = 0;

        // ── Канал ──────────────────────────────────────────────
        if ($doChannel) {
            $this->info("\n📡 Удаляю посты из канала...");

            $posts = Blog::whereNotNull('vk_channel_post_id')->get();
            $this->line("  Найдено в БД: {$posts->count()} постов");

            $bar = $this->output->createProgressBar($posts->count());

            foreach ($posts as $blog) {
                $deleted = $this->deleteVkPost('-' . $channelId, $blog->vk_channel_post_id);

                if ($deleted) {
                    $totalDeleted++;
                } else {
                    $totalFailed++;
                }

                $blog->update([
                    'vk_channel_post_id'      => null,
                    'posted_to_vk_channel_at' => null,
                ]);

                $bar->advance();
                usleep(300_000); // 0.3с пауза (rate limit VK: ~3 req/s)
            }

            $bar->finish();
            $this->newLine();
        }

        // ── Стена ──────────────────────────────────────────────
        if ($doWall) {
            $this->info("\n🧱 Удаляю посты со стены сообщества...");

            $posts = Blog::whereNotNull('vk_wall_post_id')->get();
            $this->line("  Найдено в БД: {$posts->count()} постов");

            $bar = $this->output->createProgressBar($posts->count());

            foreach ($posts as $blog) {
                $deleted = $this->deleteVkPost('-' . $communityId, $blog->vk_wall_post_id);

                if ($deleted) {
                    $totalDeleted++;
                } else {
                    $totalFailed++;
                }

                $blog->update([
                    'vk_wall_post_id'      => null,
                    'posted_to_vk_wall_at' => null,
                ]);

                $bar->advance();
                usleep(300_000);
            }

            $bar->finish();
            $this->newLine();
        }

        $this->newLine();
        $this->info("✅ Удалено: {$totalDeleted}");

        if ($totalFailed > 0) {
            $this->warn("⚠️  Ошибок: {$totalFailed} (посты могли быть удалены ранее вручную — флаги сброшены)");
        }

        return self::SUCCESS;
    }

    protected function deleteVkPost(string $ownerId, int $postId): bool
    {
        try {
            $response = Http::timeout(15)
                ->asForm()
                ->post($this->apiBase . 'wall.delete', [
                    'owner_id'     => $ownerId,
                    'post_id'      => $postId,
                    'access_token' => $this->accessToken,
                    'v'            => $this->apiVersion,
                ]);

            $body = $response->json();

            if (isset($body['error'])) {
                // Код 15 = пост не найден (уже удалён) — не считаем ошибкой
                if (($body['error']['error_code'] ?? 0) === 15) {
                    return true;
                }

                Log::warning('[VK delete] wall.delete ошибка', [
                    'owner_id' => $ownerId,
                    'post_id'  => $postId,
                    'error'    => $body['error'],
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('[VK delete] exception', [
                'owner_id' => $ownerId,
                'post_id'  => $postId,
                'error'    => $e->getMessage(),
            ]);
            return false;
        }
    }
}
