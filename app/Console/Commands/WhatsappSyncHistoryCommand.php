<?php

namespace App\Console\Commands;

use App\Models\Blog;
use App\Services\WhatsappPostingService;
use Illuminate\Console\Command;

class WhatsappSyncHistoryCommand extends Command
{
    protected $signature = 'whatsapp:sync-history {count=5}';
    protected $description = 'Принудительно переносит посты в WhatsApp с выводом ответов API';

    public function handle(WhatsappPostingService $waService)
    {
        $count = (int) $this->argument('count');
        $this->info("Диагностика: Перенос {$count} постов...");

        $posts = Blog::whereNotNull('telegram_message_id')->orderBy('id', 'desc')->limit($count)->get()->reverse();

        foreach ($posts as $post) {
            $this->info("Пост ID {$post->id}: {$post->name}");

            $title = strip_tags($post->name);
            $text = strip_tags($post->getAttributes()['text'] ?? '');
            $message = "*{$title}*\n\n{$text}";

            $imagePaths = [];
            if ($post->image) $imagePaths[] = $post->image;
            $videoPaths = $post->video_path ? explode(',', $post->video_path) : [];

            $results = $waService->postToGroup($message, $imagePaths, $videoPaths);

            foreach ($results as $res) {
                if (isset($res['idMessage'])) {
                    $this->info("✅ Успех! ID сообщения: {$res['idMessage']}");
                } else {
                    $this->error("❌ Ошибка API: " . json_encode($res, JSON_UNESCAPED_UNICODE));
                }
            }
        }
    }
}
