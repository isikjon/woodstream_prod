<?php

namespace App\Console\Commands;

use App\Models\Blog;
use App\Services\VkPostingService;
use Illuminate\Console\Command;

class VkRetryFailed extends Command
{
    protected $signature = 'vk:retry-failed
                            {--days=0 : За сколько дней искать (0 = все время)}
                            {--limit=0 : Максимум постов за один запуск (0 = все)}
                            {--wall : Также отправить на стену (по умолчанию только канал)}';

    protected $description = 'Повторно отправить в VK посты, которые не были опубликованы';

    public function handle(): int
    {
        $vkService = app(VkPostingService::class);

        if (!$vkService->isConfigured()) {
            $this->error('VK не настроен. Заполните VK_ACCESS_TOKEN и VK_COMMUNITY_ID в .env');
            return self::FAILURE;
        }

        $days     = (int) $this->option('days');
        $limit    = (int) $this->option('limit');
        $alsoWall = (bool) $this->option('wall');

        $query = Blog::where('status', 1)
            ->whereNull('vk_channel_post_id');

        if ($days > 0) {
            $query->where('created_at', '>=', now()->subDays($days));
        }

        $query->orderByDesc('created_at'); // свежие первыми

        if ($limit > 0) {
            $query->limit($limit);
        }

        $posts = $query->get();

        if ($posts->isEmpty()) {
            $this->info($days > 0 ? "Нет неотправленных постов за последние {$days} дней." : "Нет неотправленных постов.");
            return self::SUCCESS;
        }

        $this->info("Найдено {$posts->count()} неотправленных постов. Начинаю...");
        $bar = $this->output->createProgressBar($posts->count());

        $channelOk = 0;
        $channelFail = 0;
        $wallOk = 0;
        $wallFail = 0;

        foreach ($posts as $blog) {
            $postId = $vkService->postToChannel($blog);
            if ($postId) {
                $channelOk++;
            } else {
                $channelFail++;
            }

            if ($alsoWall && !$blog->vk_wall_post_id) {
                $wallPostId = $vkService->postToWall($blog);
                if ($wallPostId) {
                    $wallOk++;
                } else {
                    $wallFail++;
                }
            }

            $bar->advance();
            usleep(500_000); // 0.5s пауза между постами (rate limit VK)
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Канал: {$channelOk} отправлено, {$channelFail} ошибок");
        if ($alsoWall) {
            $this->info("Стена: {$wallOk} отправлено, {$wallFail} ошибок");
        }

        return self::SUCCESS;
    }
}
