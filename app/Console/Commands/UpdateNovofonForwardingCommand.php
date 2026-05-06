<?php

namespace App\Console\Commands;

use App\Models\DutyManagerSchedule;
use App\Services\NovofonService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class UpdateNovofonForwardingCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'novofon:update-forwarding';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Обновляет переадресацию в Novofon согласно расписанию дежурств';

    /**
     * Execute the console command.
     */
    public function handle(NovofonService $novofonService)
    {
        $this->info('Начинаю обновление переадресации Novofon...');

        // 1. Получаем сегодняшнего дежурного менеджера
        $todayDuty = DutyManagerSchedule::getTodayDuty();

        if (!$todayDuty || !$todayDuty->dutyManager) {
            $this->error('Дежурный менеджер на сегодня не найден в расписании.');
            Log::warning('Novofon Update Forwarding: Duty manager not found for today.');
            return 1;
        }

        $manager = $todayDuty->dutyManager;
        $phone = $manager->phone;

        if (!$phone) {
            $this->error("У менеджера {$manager->name} не указан номер телефона.");
            Log::error("Novofon Update Forwarding: Manager {$manager->name} has no phone number.");
            return 1;
        }

        $this->info("Дежурный сегодня: {$manager->name} ({$phone})");

        // 2. Получаем ID сценария из настроек
        $scenarioId = config('services.novofon.scenario_id');

        if (!$scenarioId) {
            $this->error('ID сценария Novofon не настроен в config/services.php.');
            return 1;
        }

        // 3. Вызываем API для обновления
        $success = $novofonService->updateScenarioPhone((int) $scenarioId, $phone);

        if ($success) {
            $this->info("Переадресация в Novofon успешно обновлена на номер {$phone}.");
            Log::info("Novofon Update Forwarding: Successfully updated to {$phone} for manager {$manager->name}.");
            return 0;
        } else {
            $this->error('Ошибка при обновлении переадресации в Novofon. Проверьте логи.');
            return 1;
        }
    }
}
