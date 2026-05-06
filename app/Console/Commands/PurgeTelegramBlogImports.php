<?php

namespace App\Console\Commands;

use App\Models\Blog;
use Illuminate\Console\Command;
use Throwable;

class PurgeTelegramBlogImports extends Command
{
    protected $signature = 'blog:purge-telegram-imports
                            {--delete : Удалить записи вместо снятия с публикации}
                            {--dry-run : Только показать, что будет изменено}';

    protected $description = 'Удаляет или снимает с публикации Telegram-импорты из таблицы blog.';

    public function handle(): int
    {
        try {
            $query = Blog::whereNotNull('telegram_message_id');
            $count = (clone $query)->count();
        } catch (Throwable $e) {
            $this->error('Не удалось подключиться к таблице blog на production-соединении: ' . $e->getMessage());
            return self::FAILURE;
        }

        if ($count === 0) {
            $this->info('Telegram-импортов в blog не найдено.');
            return self::SUCCESS;
        }

        $this->warn("Найдено {$count} Telegram-импортов в blog.");

        if ($this->option('dry-run')) {
            $rows = (clone $query)
                ->orderByDesc('id')
                ->limit(10)
                ->get(['id', 'name', 'slug', 'telegram_message_id', 'status']);

            foreach ($rows as $row) {
                $this->line("#{$row->id} | status=" . (int) $row->status . " | tg={$row->telegram_message_id} | {$row->name}");
            }

            $this->comment('dry-run: изменений не внесено.');
            return self::SUCCESS;
        }

        if ($this->option('delete')) {
            $deleted = $query->delete();
            $this->info("Удалено {$deleted} Telegram-импортов из blog.");
            return self::SUCCESS;
        }

        $updated = $query->update(['status' => 0]);
        $this->info("Снято с публикации {$updated} Telegram-импортов из blog.");

        return self::SUCCESS;
    }
}
