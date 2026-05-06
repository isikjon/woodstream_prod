<?php

namespace App\Console\Commands;

use App\Services\LocalVkAutomationService;
use App\Services\LocalVkPublisherService;
use Illuminate\Console\Command;

class LocalVkTickCommand extends Command
{
    protected $signature = 'local-vk:tick';

    protected $description = 'Один фоновый проход локального пайплайна Telegram -> VK + WhatsApp Desktop';

    public function handle(
        LocalVkAutomationService $automationService,
        LocalVkPublisherService $publisherService,
    ): int
    {
        $status = $automationService->getStatus();
        $settings = $status['settings'] ?? [];

        if (!$automationService->shouldRunWorker($settings)) {
            $this->line('Automation disabled');
            return self::SUCCESS;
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

        return self::SUCCESS;
    }
}
