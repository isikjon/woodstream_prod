<?php

namespace App\Console\Commands;

use App\Models\DutyManager;
use App\Models\DutyManagerSchedule;
use App\Services\DutyRosterService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

/**
 * Универсальная команда управления дежурствами.
 * Заменяет: duty:force, duty:rebuild, duty:debug
 */
class DutyManage extends Command
{
    protected $signature = 'duty:manage
        {action=status : Действие: status, force, rebuild, fix-orders}
        {--phone= : Телефон менеджера (для force/rebuild --start)}
        {--id= : ID менеджера (для force/rebuild --start)}
        {--name= : Имя менеджера (для force/rebuild --start)}
        {--days=30 : Дней вперёд (для rebuild)}
        {--start= : Имя менеджера, с кого начать сегодня (для rebuild)}';

    protected $description = 'Управление дежурствами: status, force, rebuild, fix-orders';

    public function handle(DutyRosterService $service): int
    {
        return match ($this->argument('action')) {
            'status' => $this->showStatus(),
            'force' => $this->forceManager($service),
            'rebuild' => $this->rebuild($service),
            'fix-orders' => $this->fixOrders($service),
            default => $this->showHelp(),
        };
    }

    private function showStatus(): int
    {
        $this->info('═══ Менеджеры ═══');
        $managers = DutyManager::active()->ordered()->get();

        $this->table(
            ['ID', 'Имя', 'Телефон', 'WhatsApp', 'Instagram', 'Telegram', 'Order'],
            $managers->map(fn($m) => [
                $m->id, $m->name, $m->phone, $m->whatsapp,
                $m->instagram, $m->telegram, $m->order,
            ])->toArray()
        );

        $this->newLine();
        $this->info('═══ Расписание (7 дней) ═══');

        $start = Carbon::today()->subDays(2);
        $end = Carbon::today()->addDays(7);
        $today = Carbon::today()->toDateString();

        $schedules = DutyManagerSchedule::whereBetween('duty_date', [
            $start->toDateString(), $end->toDateString(),
        ])->with('dutyManager')->orderBy('duty_date')->get();

        $rows = [];
        foreach ($schedules as $s) {
            $date = $s->duty_date->toDateString();
            $marker = $date === $today ? ' << СЕГОДНЯ' : '';
            $rows[] = [
                $s->duty_date->format('d.m.Y (D)'),
                $s->dutyManager?->name ?? '???',
                $s->dutyManager?->phone ?? '',
                $s->is_current ? 'V' : '',
                $marker,
            ];
        }

        $this->table(['Дата', 'Менеджер', 'Телефон', 'Текущий', ''], $rows);

        // Проверка ротации
        $this->newLine();
        $future = DutyManagerSchedule::where('duty_date', '>=', $today)
            ->orderBy('duty_date')->with('dutyManager')->get();

        $errors = 0;
        $prevIdx = null;
        foreach ($future as $s) {
            $curIdx = $managers->search(fn($m) => $m->id === $s->duty_manager_id);
            if ($prevIdx !== null && $curIdx !== false) {
                $expected = ($prevIdx + 1) % $managers->count();
                if ($curIdx !== $expected) {
                    $errors++;
                }
            }
            $prevIdx = $curIdx;
        }

        if ($errors === 0) {
            $this->info('Ротация корректна');
        } else {
            $this->error("Нарушений ротации: {$errors}. Запустите: php artisan duty:manage rebuild");
        }

        // Якорь ротации (из файла + кэш)
        $anchorPath = storage_path('app/duty_anchor.json');
        $anchor = Cache::get('duty_rotation_anchor');
        $anchorSource = 'cache';
        if (!$anchor && file_exists($anchorPath)) {
            $anchor = json_decode(file_get_contents($anchorPath), true);
            $anchorSource = 'file';
        }
        if ($anchor && isset($anchor['date'], $anchor['manager_id'])) {
            $anchorManager = DutyManager::find($anchor['manager_id']);
            $anchorName = $anchorManager ? $anchorManager->name : "ID={$anchor['manager_id']}";
            $this->newLine();
            $this->info("Якорь ротации ({$anchorSource}): {$anchor['date']} → {$anchorName}");
        } else {
            $this->newLine();
            $this->warn('Якорь ротации не установлен (используется fallback по последней записи)');
        }

        return self::SUCCESS;
    }

    private function forceManager(DutyRosterService $service): int
    {
        $manager = $this->findManager();
        if (!$manager) {
            $this->error('Менеджер не найден. Используйте: duty:manage status — для списка.');
            return self::FAILURE;
        }

        $record = $service->forceManager($manager);
        $m = $record->dutyManager;

        $this->newLine();
        $this->info("Дежурный на " . now()->toDateString() . ": {$m->name}");
        $this->info("  Телефон:  {$m->phone}");
        $this->info("  Telegram: {$m->telegram}");
        $this->info("  WhatsApp: {$m->whatsapp}");

        return self::SUCCESS;
    }

    private function rebuild(DutyRosterService $service): int
    {
        $days = (int) $this->option('days');

        // Определяем стартового менеджера
        $startWith = null;
        $startName = $this->option('start') ?: $this->option('name');
        if ($startName) {
            $startWith = DutyManager::where('name', 'LIKE', "%{$startName}%")->first();
            if (!$startWith) {
                $this->error("Менеджер '{$startName}' не найден.");
                return self::FAILURE;
            }
            $this->info("Начинаем с: {$startWith->name}");
        } elseif ($this->option('id')) {
            $startWith = DutyManager::find($this->option('id'));
        } elseif ($this->option('phone')) {
            $digits = preg_replace('/\D+/', '', $this->option('phone'));
            $last10 = strlen($digits) >= 10 ? substr($digits, -10) : $digits;
            $startWith = DutyManager::where('phone', 'LIKE', "%{$last10}%")->first();
        }

        $this->warn("Пересборка расписания на {$days} дней...");

        $result = $service->rebuildSchedule($days, $startWith);

        if (isset($result['error'])) {
            $this->error('Ошибка: ' . $result['error']);
            return self::FAILURE;
        }

        $this->info("Удалено: {$result['deleted']}, создано: {$result['created']}");

        // Показать результат
        return $this->showStatus();
    }

    private function fixOrders(DutyRosterService $service): int
    {
        $fixed = $service->ensureUniqueOrders();

        if ($fixed) {
            $this->info('Order-значения исправлены:');
        } else {
            $this->info('Order-значения уже корректны:');
        }

        $managers = DutyManager::active()->ordered()->get();
        foreach ($managers as $m) {
            $this->line("  {$m->order}. {$m->name} (ID={$m->id})");
        }

        return self::SUCCESS;
    }

    private function findManager(): ?DutyManager
    {
        if ($id = $this->option('id')) {
            return DutyManager::find($id);
        }

        if ($phone = $this->option('phone')) {
            $digits = preg_replace('/\D+/', '', $phone);
            $last10 = strlen($digits) >= 10 ? substr($digits, -10) : $digits;
            return DutyManager::where('phone', 'LIKE', "%{$last10}%")
                ->orWhere('whatsapp', 'LIKE', "%{$last10}%")
                ->first();
        }

        if ($name = $this->option('name')) {
            return DutyManager::where('name', 'LIKE', "%{$name}%")->first();
        }

        $this->error('Укажите --phone, --id или --name');
        return null;
    }

    private function showHelp(): int
    {
        $this->info('Доступные действия:');
        $this->line('  status     — показать расписание и проверить ротацию');
        $this->line('  force      — назначить менеджера на сегодня (--phone/--id/--name)');
        $this->line('  rebuild    — пересобрать расписание (--days=30 --start=Имя)');
        $this->line('  fix-orders — исправить дублирующиеся порядковые номера');
        $this->newLine();
        $this->line('Примеры:');
        $this->line('  php artisan duty:manage status');
        $this->line('  php artisan duty:manage force --phone=89372164317');
        $this->line('  php artisan duty:manage rebuild --start=Ольга --days=60');

        return self::SUCCESS;
    }
}
