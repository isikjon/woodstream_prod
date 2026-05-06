<?php

namespace App\Console\Commands;

use App\Services\LocalVkPublisherService;
use Illuminate\Console\Command;

class LocalVkProcessCommand extends Command
{
    protected $signature = 'local-vk:process
                            {--channel=woodstream : Username канала без @}
                            {--sync-limit=20 : Сколько постов максимум забирать из Telegram за проход}
                            {--publish-limit=10 : Сколько post-ов максимум публиковать за проход}
                            {--method=auto : Метод sync: auto|api|scrape}
                            {--include-failed : Повторно брать failed вместе с pending}';

    protected $description = 'Один проход локального пайплайна: Telegram -> очередь -> VK + WhatsApp Desktop';

    public function handle(LocalVkPublisherService $service): int
    {
        $channel = (string) $this->option('channel');
        $syncLimit = max(1, (int) $this->option('sync-limit'));
        $publishLimit = max(1, (int) $this->option('publish-limit'));
        $method = (string) $this->option('method');
        $includeFailed = (bool) $this->option('include-failed');

        $this->info("=== local-vk:process @{$channel} ===");

        $syncResult = $service->syncFromTelegram($channel, $syncLimit, $method);
        $this->line('Sync: ' . ($syncResult['ok'] ? 'ok' : 'fail'));
        if (!empty($syncResult['output'])) {
            $this->line(trim($syncResult['output']));
        }
        if (!empty($syncResult['error_output'])) {
            $this->warn(trim($syncResult['error_output']));
        }

        $publishResult = $service->publishPending($publishLimit, $includeFailed);
        $this->line("Publish total: {$publishResult['total']}");
        $this->line("Published: {$publishResult['published']}");
        $this->line("Failed: {$publishResult['failed']}");

        foreach ($publishResult['results'] ?? [] as $row) {
            $ok = (bool) ($row['result']['ok'] ?? false);
            $prefix = $ok ? '[OK]' : '[FAIL]';
            $this->line("{$prefix} {$row['post_id']} {$row['tg_url']}");
            if (!$ok && !empty($row['result']['error'])) {
                $this->warn('  ' . $row['result']['error']);
            }
        }

        return ($publishResult['failed'] ?? 0) > 0 ? self::FAILURE : self::SUCCESS;
    }
}
