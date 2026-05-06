<?php

namespace App\Console\Commands;

use App\Services\LocalVkAutomationService;
use App\Services\LocalVkPublisherService;
use Illuminate\Console\Command;

class LocalVkWatchCommand extends Command
{
    protected $signature = 'local-vk:watch
                            {--interval= : Override интервал в секундах для polling loop}';

    protected $description = 'Автономный цикл локального пайплайна Telegram -> VK + WhatsApp Desktop';

    public function handle(
        LocalVkAutomationService $automationService,
        LocalVkPublisherService $publisherService,
    ): int
    {
        $status = $automationService->getStatus();
        $overrideInterval = (int) ($this->option('interval') ?? 0);
        $interval = $overrideInterval > 0
            ? max(LocalVkAutomationService::MIN_INTERVAL_SECONDS, $overrideInterval)
            : max(LocalVkAutomationService::MIN_INTERVAL_SECONDS, (int) ($status['settings']['interval_seconds'] ?? LocalVkAutomationService::DEFAULT_INTERVAL_SECONDS));

        $this->info("Запущен local-vk:watch, interval={$interval}s");
        $this->line('Остановить: Ctrl+C');

        while (true) {
            $status = $automationService->getStatus();
            $settings = $status['settings'];
            $interval = $overrideInterval > 0
                ? max(LocalVkAutomationService::MIN_INTERVAL_SECONDS, $overrideInterval)
                : max(LocalVkAutomationService::MIN_INTERVAL_SECONDS, (int) ($settings['interval_seconds'] ?? LocalVkAutomationService::DEFAULT_INTERVAL_SECONDS));

            $this->newLine();
            $this->info('[' . now()->format('Y-m-d H:i:s') . '] Новый проход');

            if (!$automationService->shouldRunWorker($settings)) {
                $this->line('Оба режима выключены, жду следующего цикла.');
                sleep($interval);
                continue;
            }

            $result = $automationService->tick($publisherService);

            if (isset($result['sync'])) {
                $this->line('Sync: ' . (($result['sync']['ok'] ?? false) ? 'ok' : 'fail'));
            }

            if (isset($result['publish'])) {
                $this->line(sprintf(
                    'Publish: total=%d ok=%d fail=%d',
                    (int) ($result['publish']['total'] ?? 0),
                    (int) ($result['publish']['published'] ?? 0),
                    (int) ($result['publish']['failed'] ?? 0),
                ));
            }

            sleep($interval);
        }
    }
}
