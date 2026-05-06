<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TelegramVkProcessCommand extends Command
{
    protected $signature = 'tgvk:process
                            {--channel=woodstream : Username канала без @}
                            {--sync-limit=20 : Лимит синхронизации}
                            {--publish-limit=10 : Лимит публикации}
                            {--method=auto : Метод sync: auto|api|scrape}
                            {--include-failed : Повторять failed}';

    protected $description = 'Один проход: подтянуть Telegram и опубликовать pending в VK';

    public function handle(): int
    {
        $this->call('tgvk:sync', [
            '--channel' => $this->option('channel'),
            '--limit' => (int) $this->option('sync-limit'),
            '--method' => $this->option('method'),
        ]);

        $this->call('tgvk:publish-pending', [
            '--limit' => (int) $this->option('publish-limit'),
            '--include-failed' => (bool) $this->option('include-failed'),
        ]);

        return self::SUCCESS;
    }
}
