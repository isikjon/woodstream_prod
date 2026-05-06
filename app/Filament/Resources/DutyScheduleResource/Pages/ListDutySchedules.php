<?php

namespace App\Filament\Resources\DutyScheduleResource\Pages;

use App\Filament\Resources\DutyScheduleResource;
use App\Models\DutyManager;
use App\Models\DutyManagerSchedule;
use App\Services\DutyRosterService;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms;
use Filament\Notifications\Notification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ListDutySchedules extends ListRecords
{
    protected static string $resource = DutyScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('rebuild_schedule')
                ->label('Перестроить порядок дежурств')
                ->icon('heroicon-o-arrows-up-down')
                ->color('warning')
                ->modalHeading('Перестройка порядка дежурств')
                ->modalDescription('Установите стартовую дату и порядок менеджеров. Дежурства будут автоматически распределены по датам.')
                ->modalWidth('2xl')
                ->form([
                    Forms\Components\DatePicker::make('start_date')
                        ->label('Стартовая дата')
                        ->required()
                        ->default(now())
                        ->native(false)
                        ->displayFormat('d.m.Y')
                        ->helperText('С какой даты начать распределение дежурств')
                        ->live()
                        ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                            $this->updateDatesPreview($state, $set, $get);
                        }),
                    
                    Forms\Components\Section::make()
                        ->schema([
                            Forms\Components\Repeater::make('managers')
                                ->label('Порядок менеджеров')
                                ->schema([
                                    Forms\Components\Hidden::make('id'),
                                    Forms\Components\Grid::make(3)
                                        ->schema([
                                            Forms\Components\TextInput::make('name')
                                                ->label('Имя')
                                                ->disabled()
                                                ->dehydrated(false),
                                            Forms\Components\TextInput::make('assigned_date')
                                                ->label('Дата дежурства')
                                                ->disabled()
                                                ->dehydrated(false)
                                                ->formatStateUsing(fn ($state) => $state ? Carbon::parse($state)->format('d.m.Y') : '—'),
                                            Forms\Components\TextInput::make('phone')
                                                ->label('Телефон')
                                                ->disabled()
                                                ->dehydrated(false),
                                        ])
                                ])
                                ->defaultItems(0)
                                ->addable(false)
                                ->deletable(false)
                                ->reorderable(true)
                                ->reorderableWithButtons()
                                ->collapsible()
                                ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                                ->live()
                                ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                    $this->updateDatesPreview($get('start_date'), $set, $get);
                                })
                        ])
                        ->collapsible()
                ])
                ->fillForm(function () {
                    $allManagers = DutyManager::active()->ordered()->get();
                    
                    $schedules = DutyManagerSchedule::where('duty_date', '>=', now()->toDateString())
                        ->orderBy('duty_date', 'asc')
                        ->pluck('duty_manager_id')
                        ->map(fn ($id) => (int) $id)
                        ->toArray();

                    $orderedManagers = collect();
                    $usedManagerIds = [];

                    foreach ($schedules as $managerId) {
                        $manager = $allManagers->firstWhere('id', $managerId);
                        if ($manager && !in_array((int) $manager->id, $usedManagerIds, true)) {
                            $orderedManagers->push([
                                'id' => $manager->id,
                                'name' => $manager->name,
                                'phone' => $manager->phone,
                                'assigned_date' => now()->addDays($orderedManagers->count())->format('Y-m-d'),
                            ]);
                            $usedManagerIds[] = (int) $manager->id;
                        }
                    }

                    foreach ($allManagers as $manager) {
                        if (!in_array((int) $manager->id, $usedManagerIds, true)) {
                            $orderedManagers->push([
                                'id' => $manager->id,
                                'name' => $manager->name,
                                'phone' => $manager->phone,
                                'assigned_date' => now()->addDays($orderedManagers->count())->format('Y-m-d'),
                            ]);
                            $usedManagerIds[] = (int) $manager->id;
                        }
                    }

                    return [
                        'start_date' => now()->format('Y-m-d'),
                        'managers' => $orderedManagers->toArray(),
                    ];
                })
                ->action(function (array $data) {
                    $this->rebuildSchedule($data);
                }),
            
            Actions\Action::make('clear_cache')
                ->label('Сбросить кеш')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Сброс кеша дежурств')
                ->modalDescription('Это действие сбросит кеш дежурств и обновит данные на сайте.')
                ->action(function () {
                    $this->clearAllDutyCache();
                    
                    Notification::make()
                        ->title('Кеш дежурств сброшен')
                        ->success()
                        ->send();
                }),
        ];
    }

    protected function canCreate(): bool
    {
        return false;
    }

    public function mount(): void
    {
        parent::mount();
        $this->ensureTodayHasDuty();
    }

    protected function ensureTodayHasDuty(): void
    {
        $today = now()->toDateString();
        $todayRecord = DutyManagerSchedule::where('duty_date', $today)->first();

        if ($todayRecord) {
            if (!$todayRecord->is_current) {
                DutyManagerSchedule::where('is_current', true)
                    ->where('duty_date', '!=', $today)
                    ->update(['is_current' => false]);

                $todayRecord->is_current = true;
                $todayRecord->save();

                $this->logDuty('ensure.set_current', [
                    'record_id' => $todayRecord->id,
                    'manager_id' => $todayRecord->duty_manager_id,
                    'manager_name' => $todayRecord->dutyManager?->name
                ]);
            }
            return;
        }

        $lastSchedule = DutyManagerSchedule::where('duty_date', '<', $today)
            ->orderBy('duty_date', 'desc')
            ->first();

        $managers = DutyManager::active()->ordered()->get();
        if ($managers->isEmpty()) {
            $this->logDuty('ensure.no_managers', ['date' => $today]);
            return;
        }

        $nextManagerIndex = 0;
        if ($lastSchedule) {
            $lastIndex = $managers->search(fn($m) => $m->id === $lastSchedule->duty_manager_id);
            if ($lastIndex !== false) {
                $nextManagerIndex = ($lastIndex + 1) % $managers->count();
            }
        }

        $manager = $managers[$nextManagerIndex];

        DutyManagerSchedule::where('is_current', true)->update(['is_current' => false]);

        $newRecord = DutyManagerSchedule::create([
            'duty_date' => $today,
            'duty_manager_id' => $manager->id,
            'is_current' => true,
        ]);

        $this->logDuty('ensure.created_today', [
            'record_id' => $newRecord->id,
            'date' => $today,
            'manager_id' => $manager->id,
            'manager_name' => $manager->name,
            'based_on_last' => $lastSchedule ? [
                'date' => $lastSchedule->duty_date->format('Y-m-d'),
                'manager_id' => $lastSchedule->duty_manager_id
            ] : null
        ]);

        $this->clearAllDutyCache();
    }

    protected function updateDatesPreview($startDate, Forms\Set $set, Forms\Get $get): void
    {
        if (!$startDate) {
            return;
        }

        $managers = $get('managers') ?? [];
        $date = Carbon::parse($startDate);

        foreach ($managers as $index => $manager) {
            $set("managers.{$index}.assigned_date", $date->copy()->addDays($index)->format('Y-m-d'));
        }
    }

    protected function rebuildSchedule(array $data): void
    {
        try {
            DB::connection('production')->beginTransaction();

            $startDate = Carbon::parse($data['start_date']);
            $managers = $data['managers'];

            $this->logDuty('rebuild.start', [
                'start_date' => $startDate->format('Y-m-d'),
                'managers_count' => count($managers),
                'managers' => collect($managers)->map(fn($m) => [
                    'id' => $m['id'],
                    'name' => $m['name'] ?? null
                ])->toArray()
            ]);

            $datesToClear = DutyManagerSchedule::where('duty_date', '>=', $startDate->format('Y-m-d'))
                ->pluck('duty_date')
                ->map(fn ($d) => $d instanceof Carbon ? $d->format('Y-m-d') : (string) $d)
                ->toArray();

            $deletedCount = DutyManagerSchedule::where('duty_date', '>=', $startDate->format('Y-m-d'))->delete();

            $this->logDuty('rebuild.deleted_old', [
                'count' => $deletedCount,
                'from_date' => $startDate->format('Y-m-d')
            ]);

            foreach ($managers as $index => $manager) {
                $dutyDate = $startDate->copy()->addDays($index);
                $datesToClear[] = $dutyDate->format('Y-m-d');
                
                // Устанавливаем ЯКОРЬ на первый день нового расписания
                // Это критично, чтобы healToday не перезаписывал базу старыми данными
                if ($index === 0) {
                    app(DutyRosterService::class)->setAnchor($dutyDate->format('Y-m-d'), $manager['id']);
                }

                $record = DutyManagerSchedule::create([
                    'duty_date' => $dutyDate->format('Y-m-d'),
                    'duty_manager_id' => $manager['id'],
                    'is_current' => $dutyDate->isToday(),
                ]);

                $this->logDuty('rebuild.created', [
                    'record_id' => $record->id,
                    'date' => $dutyDate->format('Y-m-d'),
                    'manager_id' => $manager['id'],
                    'manager_name' => $manager['name'] ?? null,
                    'is_today' => $dutyDate->isToday()
                ]);
            }

            DutyManagerSchedule::query()->update(['is_current' => false]);
            DutyManagerSchedule::where('duty_date', now()->format('Y-m-d'))
                ->update(['is_current' => true]);

            DB::connection('production')->commit();

            $this->clearAllDutyCache(array_unique($datesToClear));

            $this->logDuty('rebuild.complete', [
                'created_count' => count($managers),
                'start_date' => $startDate->format('Y-m-d')
            ]);

            Notification::make()
                ->title('Порядок дежурств успешно перестроен!')
                ->success()
                ->body(sprintf('Создано %d дежурств начиная с %s', count($managers), $startDate->format('d.m.Y')))
                ->send();

        } catch (\Exception $e) {
            DB::connection('production')->rollBack();

            $this->logDuty('rebuild.error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            Notification::make()
                ->title('Ошибка при перестройке дежурств')
                ->danger()
                ->body($e->getMessage())
                ->send();
        }
    }

    protected function getTableQuery(): Builder
    {
        return parent::getTableQuery()
            ->where('duty_date', '>=', now()->subDay()->toDateString())
            ->orderBy('duty_date', 'asc')
            ->limit(4);
    }

    protected function paginateTableQuery(Builder $query): \Illuminate\Contracts\Pagination\Paginator
    {
        return $query->simplePaginate(4);
    }

    protected function clearAllDutyCache(array $dates = []): void
    {
        // Используем сервис для консистентной очистки ВСЕХ ключей кэша дежурств
        app(\App\Services\DutyRosterService::class)->clearCache($dates ?: null);
        
        $this->logDuty('cache.cleared', ['dates' => $dates ?: 'all']);
    }

    protected function logDuty(string $event, array $context): void
    {
        Log::channel('duty')->info("duty.admin.{$event}", array_merge($context, [
            'timestamp' => now()->toIso8601String()
        ]));
    }
}
