<?php

namespace App\Console\Commands;

use App\Services\TelegramVkPublicationService;
use Illuminate\Console\Command;

class TelegramVkPublishPendingCommand extends Command
{
    protected $signature = 'tgvk:publish-pending
                            {--limit=10 : Максимум записей за запуск}
                            {--include-failed : Повторять также failed записи}';

    protected $description = 'Опубликовать в VK pending-записи из реестра TG -> VK';

    public function handle(TelegramVkPublicationService $service): int
    {
        $limit = (int) $this->option('limit');
        $includeFailed = (bool) $this->option('include-failed');

        $result = $service->publishPending($limit, $includeFailed);

        $this->info("Всего выбрано: {$result['total']}");
        $this->info("Опубликовано: {$result['published']}");
        $this->info("Ошибок: {$result['failed']}");
        $this->info("Пропущено до готовности: {$result['skipped']}");

        return self::SUCCESS;
    }
}
