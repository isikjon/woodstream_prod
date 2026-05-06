<?php

namespace App\Services;

use App\Models\DutyManager;
use App\Models\DutyManagerSchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class DutyRosterService
{
    /** Все ключи кэша, которые мы используем. Единое место — больше нигде не дублируется. */
    private const CACHE_KEYS = [
        'duty_manager_payload_{date}',
        'duty_manager_phone_{date}',
        'duty_manager_contacts_{date}',
        'duty_manager_whatsapp_{date}',
        'duty_manager_telegram_{date}',
        'duty_socials_{date}',
        'duty_contacts_{date}',
        'duty_today_{date}',
        'duty_phone_{date}',
        'duty_whatsapp_{date}',
    ];

    private const CACHE_KEYS_GLOBAL = [
        'duty_manager_options',
        'duty_manager_snapshot_last',
        'duty_manager_id',
        'current_duty_manager',
        'duty_rotation_anchor',
    ];

    // ────────────────────────────────────────────────────
    // PUBLIC API
    // ────────────────────────────────────────────────────

    /**
     * Получить данные дежурного менеджера на дату (по умолчанию — сегодня).
     * Кэшируется на 60 секунд.
     */
    public function getDuty(?string $date = null): array
    {
        $targetDate = $date ? Carbon::parse($date)->toDateString() : now()->toDateString();
        $cacheKey = 'duty_manager_payload_' . $targetDate;

        return Cache::remember($cacheKey, 60, function () use ($targetDate) {
            return $this->resolveDuty($targetDate);
        });
    }

    /**
     * Проверить и починить дежурство на сегодня.
     * - Если записи нет — создать
     * - Если менеджер неправильный — исправить (если не forced)
     * - Гарантировать ровно одну запись с is_current=true
     */
    public function healToday(): array
    {
        $targetDate = now()->toDateString();
        $this->log('heal.start', ['date' => $targetDate]);

        // Фиксим дубликаты order
        $this->ensureUniqueOrders();

        $record = DutyManagerSchedule::whereDate('duty_date', $targetDate)->first();

        if (!$record) {
            // Записи нет — создаём
            $manager = $this->getExpectedManagerForDate($targetDate);
            if (!$manager) {
                $this->log('heal.no_managers', []);
                return $this->emptyPayload($targetDate);
            }

            $record = DutyManagerSchedule::create([
                'duty_date' => $targetDate,
                'duty_manager_id' => $manager->id,
                'is_current' => true,
            ]);

            $this->log('heal.created', [
                'manager' => $manager->name,
                'id' => $record->id,
            ]);
        } else {
            // Запись есть — проверяем корректность
            $isForced = Cache::has('duty_forced_' . $targetDate);

            if (!$isForced) {
                $expected = $this->getExpectedManagerForDate($targetDate);
                if ($expected && $record->duty_manager_id !== $expected->id) {
                    $old = $record->dutyManager?->name;
                    $record->duty_manager_id = $expected->id;
                    $record->save();

                    $this->log('heal.fixed_rotation', [
                        'was' => $old,
                        'now' => $expected->name,
                    ]);
                }
            }
        }

        // Гарантируем: is_current ТОЛЬКО у записи на сегодня
        DutyManagerSchedule::where('id', '!=', $record->id)
            ->where('is_current', true)
            ->update(['is_current' => false]);

        if (!$record->is_current) {
            $record->is_current = true;
            $record->save();
        }

        $this->clearCache([$targetDate]);

        $record->load('dutyManager');
        return $this->payloadFromRecord($record, $targetDate);
    }

    /**
     * Заполнить расписание на N дней вперёд от сегодня.
     * Создаёт только отсутствующие записи, проверяет корректность существующих.
     */
    public function fillSchedule(int $days = 30): array
    {
        $this->ensureUniqueOrders();
        $managers = DutyManager::active()->ordered()->get();

        if ($managers->isEmpty()) {
            return ['created' => 0, 'repaired' => 0, 'error' => 'no_managers'];
        }

        $today = Carbon::today();
        $endDate = $today->copy()->addDays($days);

        // Определяем стартовый индекс от вчерашнего дня
        $startIdx = $this->getExpectedIndexForDate($today->toDateString(), $managers);

        $created = 0;
        $repaired = 0;
        $current = $today->copy();
        $idx = $startIdx;

        while ($current->lte($endDate)) {
            $dateStr = $current->toDateString();
            $expectedManager = $managers[$idx];
            $isForced = Cache::has('duty_forced_' . $dateStr);

            $record = DutyManagerSchedule::whereDate('duty_date', $dateStr)->first();

            if (!$record) {
                DutyManagerSchedule::create([
                    'duty_date' => $dateStr,
                    'duty_manager_id' => $expectedManager->id,
                    'is_current' => $current->isToday(),
                ]);
                $created++;
            } elseif (!$isForced && $record->duty_manager_id !== $expectedManager->id) {
                $record->duty_manager_id = $expectedManager->id;
                $record->is_current = $current->isToday();
                $record->save();
                $repaired++;
            } elseif ($isForced) {
                // Принудительное назначение — сдвигаем ожидание
                $forcedIdx = $managers->search(fn($m) => $m->id === $record->duty_manager_id);
                if ($forcedIdx !== false) {
                    $idx = $forcedIdx;
                }
            }

            $idx = ($idx + 1) % $managers->count();
            $current->addDay();
        }

        $this->clearCache();

        $this->log('fill.complete', [
            'created' => $created,
            'repaired' => $repaired,
            'days' => $days,
        ]);

        return ['created' => $created, 'repaired' => $repaired];
    }

    /**
     * Полная пересборка: удалить ВСЕ записи с сегодня и создать заново.
     * @param int $days Дней вперёд
     * @param DutyManager|null $startWith Начать с этого менеджера сегодня (если null — вычисляем от вчера)
     */
    public function rebuildSchedule(int $days = 30, ?DutyManager $startWith = null): array
    {
        $this->ensureUniqueOrders();
        $managers = DutyManager::active()->ordered()->get();

        if ($managers->isEmpty()) {
            return ['created' => 0, 'error' => 'no_managers'];
        }

        $today = Carbon::today();
        // Удаляем ВСЕ записи (и старые, и будущие) — полный reset
        $deleted = DutyManagerSchedule::query()->delete();

        // Определяем стартовый индекс
        if ($startWith) {
            $anchorIdx = $managers->search(fn($m) => $m->id === $startWith->id);
            $anchorIdx = $anchorIdx !== false ? $anchorIdx : 0;
        } else {
            $anchorIdx = $this->getExpectedIndexForDate($today->toDateString(), $managers);
        }

        $current = $today->copy();
        $endDate = $today->copy()->addDays($days);
        $created = 0;
        $idx = $anchorIdx;

        while ($current->lte($endDate)) {
            DutyManagerSchedule::create([
                'duty_date' => $current->toDateString(),
                'duty_manager_id' => $managers[$idx]->id,
                'is_current' => $current->isToday(),
            ]);
            $idx = ($idx + 1) % $managers->count();
            $current->addDay();
            $created++;
        }

        // Очищаем forced-флаги — пересборка отменяет все ручные назначения
        for ($i = 0; $i <= $days; $i++) {
            Cache::forget('duty_forced_' . Carbon::today()->addDays($i)->toDateString());
        }

        // Ставим якорь — абсолютную точку отсчёта ротации
        $this->setAnchor($today->toDateString(), $managers[$anchorIdx]->id);

        // Защищаем сегодня forced-флагом, чтобы healToday не перезатёр
        Cache::put('duty_forced_' . $today->toDateString(), $managers[$anchorIdx]->id, now()->addHours(48));

        $this->clearCache();

        $this->log('rebuild.complete', [
            'deleted' => $deleted,
            'created' => $created,
            'start_with' => $startWith?->name,
            'anchor' => $today->toDateString() . ' => ' . $managers[$anchorIdx]->name,
        ]);

        return ['deleted' => $deleted, 'created' => $created];
    }

    /**
     * Принудительно назначить менеджера на сегодня.
     */
    public function forceManager(DutyManager $manager): DutyManagerSchedule
    {
        $today = now()->toDateString();

        DutyManagerSchedule::where('is_current', true)->update(['is_current' => false]);

        $record = DutyManagerSchedule::whereDate('duty_date', $today)->first();

        if ($record) {
            $record->update([
                'duty_manager_id' => $manager->id,
                'is_current' => true,
            ]);
        } else {
            $record = DutyManagerSchedule::create([
                'duty_date' => $today,
                'duty_manager_id' => $manager->id,
                'is_current' => true,
            ]);
        }

        // Ставим флаг — heal не перезатрёт до конца дня + запас
        Cache::put('duty_forced_' . $today, $manager->id, now()->addHours(48));

        // Обновляем якорь — ротация продолжится от этого менеджера
        $this->setAnchor($today, $manager->id);

        $this->clearCache([$today]);

        $this->log('force.set', [
            'manager' => $manager->name,
            'phone' => $manager->phone,
            'anchor' => $today . ' => ' . $manager->name,
        ]);

        return $record->fresh(['dutyManager']);
    }

    /**
     * Гарантирует уникальные последовательные order-значения.
     */
    public function ensureUniqueOrders(): bool
    {
        $managers = DutyManager::active()->orderBy('order')->orderBy('id')->get();
        $orders = $managers->pluck('order')->toArray();

        if (count($orders) === count(array_unique($orders))) {
            // Проверяем что они последовательные (1,2,3,4...)
            $sequential = range(1, count($orders));
            if ($orders === $sequential) {
                return false; // Ничего не менялось
            }
        }

        $nextOrder = 1;
        $fixed = false;
        foreach ($managers as $manager) {
            if ($manager->order !== $nextOrder) {
                $manager->order = $nextOrder;
                $manager->save();
                $fixed = true;
            }
            $nextOrder++;
        }

        if ($fixed) {
            $this->log('orders.fixed', [
                'result' => DutyManager::active()->ordered()->get()
                    ->map(fn($m) => "{$m->name}={$m->order}")->implode(', '),
            ]);
        }

        return $fixed;
    }

    // ────────────────────────────────────────────────────
    // CACHE
    // ────────────────────────────────────────────────────

    /**
     * Очистить ВСЕ ключи кэша, связанные с дежурствами.
     * @param array|null $dates Конкретные даты. Если null — очищаем на 31 день вперёд.
     */
    public function clearCache(?array $dates = null): void
    {
        if ($dates === null) {
            $dates = [];
            for ($i = -1; $i <= 31; $i++) {
                $dates[] = Carbon::today()->addDays($i)->toDateString();
            }
        }

        foreach ($dates as $date) {
            foreach (self::CACHE_KEYS as $pattern) {
                Cache::forget(str_replace('{date}', $date, $pattern));
            }
        }

        foreach (self::CACHE_KEYS_GLOBAL as $key) {
            Cache::forget($key);
        }
    }

    // ────────────────────────────────────────────────────
    // PRIVATE
    // ────────────────────────────────────────────────────

    private function resolveDuty(string $targetDate): array
    {
        $isForced = Cache::has('duty_forced_' . $targetDate);

        // 1. Прямой поиск по дате
        $record = DutyManagerSchedule::whereDate('duty_date', $targetDate)
            ->with('dutyManager')
            ->first();

        // 2. Проверяем корректность ротации (если не принудительное назначение)
        if ($record && $record->dutyManager && !$isForced) {
            $expected = $this->getExpectedManagerForDate($targetDate);
            if ($expected && $record->duty_manager_id !== $expected->id) {
                // Запись есть, но менеджер неправильный — исправляем
                $old = $record->dutyManager->name;
                $record->duty_manager_id = $expected->id;
                $record->save();
                $record->load('dutyManager');

                $this->log('resolve.auto_fixed', [
                    'date' => $targetDate,
                    'was' => $old,
                    'now' => $expected->name,
                ]);
            }
        }

        if ($record && $record->dutyManager) {
            return $this->payloadFromRecord($record, $targetDate);
        }

        // 3. Записи нет — создаём правильную автоматически
        $expected = $this->getExpectedManagerForDate($targetDate);
        if ($expected) {
            try {
                DutyManagerSchedule::where('is_current', true)->update(['is_current' => false]);

                $record = DutyManagerSchedule::create([
                    'duty_date' => $targetDate,
                    'duty_manager_id' => $expected->id,
                    'is_current' => Carbon::parse($targetDate)->isToday(),
                ]);

                $this->log('resolve.auto_created', [
                    'date' => $targetDate,
                    'manager' => $expected->name,
                ]);

                return $this->payloadFromManager($expected, $targetDate);
            } catch (\Exception $e) {
                $record = DutyManagerSchedule::whereDate('duty_date', $targetDate)
                    ->with('dutyManager')
                    ->first();
                if ($record && $record->dutyManager) {
                    return $this->payloadFromRecord($record, $targetDate);
                }
                return $this->payloadFromManager($expected, $targetDate);
            }
        }

        // 4. Крайний fallback
        $manager = DutyManager::active()->ordered()->first();
        if ($manager) {
            return $this->payloadFromManager($manager, $targetDate);
        }

        return $this->emptyPayload($targetDate);
    }

    /**
     * Определить ожидаемого менеджера на дату исходя из ротации.
     */
    private function getExpectedManagerForDate(string $date): ?DutyManager
    {
        $managers = DutyManager::active()->ordered()->get();
        if ($managers->isEmpty()) {
            return null;
        }

        $idx = $this->getExpectedIndexForDate($date, $managers);
        return $managers[$idx];
    }

    /**
     * Определить индекс менеджера в ротации на конкретную дату.
     *
     * Приоритет:
     *   1. Якорь (anchor) — абсолютная точка отсчёта, не зависит от цепочки записей
     *   2. Fallback: запись за вчера (старое поведение)
     */
    private function getExpectedIndexForDate(string $date, $managers): int
    {
        $count = $managers->count();
        if ($count === 0) return 0;

        // 1. Anchor-based — надёжный расчёт от точки отсчёта
        $anchor = $this->getAnchor();
        if ($anchor && isset($anchor['date'], $anchor['manager_id'])) {
            $anchorIdx = $managers->search(fn($m) => $m->id === $anchor['manager_id']);
            if ($anchorIdx !== false) {
                $daysDiff = Carbon::parse($anchor['date'])->startOfDay()
                    ->diffInDays(Carbon::parse($date)->startOfDay(), false);
                return (($anchorIdx + $daysDiff) % $count + $count) % $count;
            }
        }

        // 2. Fallback: смотрим кто был вчера
        $yesterday = Carbon::parse($date)->subDay()->toDateString();
        $yesterdayRecord = DutyManagerSchedule::whereDate('duty_date', $yesterday)->first();

        if ($yesterdayRecord) {
            $lastIdx = $managers->search(fn($m) => $m->id === $yesterdayRecord->duty_manager_id);
            if ($lastIdx !== false) {
                return ($lastIdx + 1) % $count;
            }
        }

        // 3. Fallback: ищем последнюю запись в БД (ближайшую к запрашиваемой дате)
        $lastRecord = DutyManagerSchedule::where('duty_date', '<', $date)
            ->orderByDesc('duty_date')
            ->first();

        if ($lastRecord) {
            $lastIdx = $managers->search(fn($m) => $m->id === $lastRecord->duty_manager_id);
            if ($lastIdx !== false) {
                $daysDiff = Carbon::parse($lastRecord->duty_date)->startOfDay()
                    ->diffInDays(Carbon::parse($date)->startOfDay(), false);
                return (($lastIdx + $daysDiff) % $count + $count) % $count;
            }
        }

        return 0;
    }

    /**
     * Установить якорь ротации — абсолютную точку отсчёта.
     * Хранится в файле (не в кэше!), чтобы пережить cache:clear / config:clear.
     */
    public function setAnchor(string $date, int $managerId): void
    {
        $data = ['date' => $date, 'manager_id' => $managerId];

        // Сохраняем в файл — переживает любые cache:clear
        $path = storage_path('app/duty_anchor.json');
        file_put_contents($path, json_encode($data));

        // Дублируем в кэш для скорости чтения
        Cache::forever('duty_rotation_anchor', $data);

        $this->log('anchor.set', [
            'date' => $date,
            'manager_id' => $managerId,
        ]);
    }

    /**
     * Получить якорь ротации. Проверяет: кэш → файл.
     */
    private function getAnchor(): ?array
    {
        // 1. Быстро из кэша
        $anchor = Cache::get('duty_rotation_anchor');
        if ($anchor && isset($anchor['date'], $anchor['manager_id'])) {
            return $anchor;
        }

        // 2. Из файла (если кэш очищен)
        $path = storage_path('app/duty_anchor.json');
        if (file_exists($path)) {
            $data = json_decode(file_get_contents($path), true);
            if ($data && isset($data['date'], $data['manager_id'])) {
                // Восстанавливаем кэш из файла
                Cache::forever('duty_rotation_anchor', $data);
                $this->log('anchor.restored_from_file', $data);
                return $data;
            }
        }

        return null;
    }

    private function payloadFromRecord(DutyManagerSchedule $record, string $date): array
    {
        $m = $record->dutyManager;
        if (!$m) {
            return $this->emptyPayload($date);
        }

        return [
            'date' => $date,
            'record_id' => $record->id,
            'manager_id' => $m->id,
            'manager_name' => $m->name,
            'phone' => $this->formatPhone($m->phone),
            'phone_href' => $this->phoneHref($m->phone),
            'vk_link' => $m->vk_link,
            'telegram_link' => $m->telegram_link,
        ];
    }

    private function payloadFromManager(DutyManager $m, string $date): array
    {
        return [
            'date' => $date,
            'record_id' => null,
            'manager_id' => $m->id,
            'manager_name' => $m->name,
            'phone' => $this->formatPhone($m->phone),
            'phone_href' => $this->phoneHref($m->phone),
            'vk_link' => $m->vk_link,
            'telegram_link' => $m->telegram_link,
        ];
    }

    private function emptyPayload(string $date): array
    {
        return [
            'date' => $date,
            'record_id' => null,
            'manager_id' => null,
            'manager_name' => null,
            'phone' => null,
            'phone_href' => null,
            'whatsapp_link' => null,
            'telegram_link' => null,
        ];
    }

    private function formatPhone(?string $phone): ?string
    {
        if (!$phone) return null;
        $d = preg_replace('/\D+/', '', $phone);
        if (strlen($d) === 10) $d = '7' . $d;
        if (strlen($d) === 11 && $d[0] === '8') $d = '7' . substr($d, 1);
        if (strlen($d) !== 11 || $d[0] !== '7') return $phone;
        return '+7 (' . substr($d, 1, 3) . ') ' . substr($d, 4, 3) . '-' . substr($d, 7, 2) . '-' . substr($d, 9, 2);
    }

    private function phoneHref(?string $phone): ?string
    {
        if (!$phone) return null;
        $d = preg_replace('/\D+/', '', $phone);
        if (strlen($d) === 10) $d = '7' . $d;
        if (strlen($d) === 11 && $d[0] === '8') $d = '7' . substr($d, 1);
        return strlen($d) === 11 ? 'tel:+' . $d : null;
    }

    private function log(string $event, array $context = []): void
    {
        Log::channel('duty')->info("duty.{$event}", array_merge($context, [
            'ts' => now()->toIso8601String(),
        ]));
    }
}
