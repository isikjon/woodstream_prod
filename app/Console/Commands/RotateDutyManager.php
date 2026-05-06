<?php

namespace App\Console\Commands;

use App\Services\DutyRosterService;
use Illuminate\Console\Command;

/**
 * Ежедневная ротация. Запускается cron-ом в 00:01.
 * Также запускается каждые 10 минут как heal — проверяет и чинит.
 */
class RotateDutyManager extends Command
{
    protected $signature = 'duty:rotate {--days=30 : Дней вперёд} {--heal : Только проверить сегодня}';
    protected $description = 'Ротация дежурных менеджеров и заполнение расписания';

    public function handle(DutyRosterService $service): int
    {
        if ($this->option('heal')) {
            $payload = $service->healToday();
            $name = $payload['manager_name'] ?? 'не найден';
            $this->info("Дежурный: {$name}");
            return self::SUCCESS;
        }

        $result = $service->fillSchedule((int) $this->option('days'));

        if (isset($result['error'])) {
            $this->error('Ошибка: ' . $result['error']);
            return self::FAILURE;
        }

        $this->info("Создано: {$result['created']}, исправлено: {$result['repaired']}");

        // Heal today для гарантии
        $payload = $service->healToday();
        $this->info("Дежурный сегодня: " . ($payload['manager_name'] ?? '?'));

        return self::SUCCESS;
    }
}
