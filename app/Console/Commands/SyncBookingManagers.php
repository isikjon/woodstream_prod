<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;
use App\Models\BookingManager;
use App\Models\Manager;

class SyncBookingManagers extends Command
{
    protected $signature = 'booking-managers:sync';
    
    protected $description = 'Синхронизирует booking_managers с booked_by из товаров, создавая недостающие записи';

    public function handle()
    {
        $this->info('=== Синхронизация менеджеров брони ===');
        $this->newLine();

        $bookedByIds = OldProduct::query()
            ->selectRaw('DISTINCT booked_by')
            ->whereNotNull('booked_by')
            ->orderBy('booked_by')
            ->pluck('booked_by')
            ->toArray();

        $this->info('Найдено уникальных booked_by в товарах: ' . count($bookedByIds));
        $this->line('ID: ' . implode(', ', $bookedByIds));
        $this->newLine();

        $existingBookingManagers = BookingManager::query()
            ->get()
            ->keyBy('id');

        $existingIds = $existingBookingManagers->keys()->toArray();
        $this->info('Существующие ID в booking_managers: ' . implode(', ', $existingIds));
        $this->newLine();

        $nameMapping = $this->getOldToNewNameMapping();
        
        $idsToProcess = array_unique(array_merge($bookedByIds, $existingIds));
        $idsToProcess = array_filter($idsToProcess, function($id) use ($bookedByIds, $existingBookingManagers, $nameMapping) {
            if (!in_array($id, $bookedByIds)) {
                return false;
            }
            
            $existing = $existingBookingManagers->get($id);
            if (!$existing) {
                return true;
            }
            
            if (str_starts_with($existing->name, 'Менеджер ')) {
                return true;
            }
            
            if (isset($nameMapping[$id]) && $existing->name !== $nameMapping[$id]['name']) {
                return true;
            }
            
            return false;
        });

        if (empty($idsToProcess)) {
            $this->info('✅ Все ID из товаров уже есть в booking_managers с правильными именами');
            return Command::SUCCESS;
        }

        $this->warn('ID для обработки: ' . implode(', ', $idsToProcess));
        $this->newLine();

        $managers = Manager::query()
            ->whereIn('id', $idsToProcess)
            ->get()
            ->keyBy('id');
        
        $created = 0;
        $createdFromMapping = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($idsToProcess as $oldId) {
            $manager = $managers->get($oldId);
            
            if ($manager) {
                $maxOrder = BookingManager::query()->max('order') ?? 0;
                
                $existing = $existingBookingManagers->get($oldId);
                $wasUpdated = $existing && ($existing->name !== $manager->name || str_starts_with($existing->name, 'Менеджер '));
                
                BookingManager::updateOrCreate(
                    ['id' => $oldId],
                    [
                        'name' => $manager->name,
                        'phone' => $manager->phone ?? null,
                        'email' => null,
                        'is_active' => $manager->is_active ?? true,
                        'order' => $existing ? $existing->order : (BookingManager::query()->max('order') ?? 0) + 1,
                    ]
                );
                
                if ($wasUpdated) {
                    $this->info("✅ Обновлен менеджер ID {$oldId}: {$manager->name} (из таблицы managers)");
                    $updated++;
                } else {
                    $this->info("✅ Создан менеджер ID {$oldId}: {$manager->name} (из таблицы managers)");
                    $created++;
                }
            } elseif (isset($nameMapping[$oldId])) {
                $mappedData = $nameMapping[$oldId];
                $existing = $existingBookingManagers->get($oldId);
                $wasUpdated = $existing && ($existing->name !== $mappedData['name'] || str_starts_with($existing->name, 'Менеджер '));
                
                $existingManager = $existingBookingManagers->firstWhere('name', $mappedData['name']);
                
                BookingManager::updateOrCreate(
                    ['id' => $oldId],
                    [
                        'name' => $mappedData['name'],
                        'phone' => $mappedData['phone'] ?? ($existingManager ? $existingManager->phone : null),
                        'email' => $existingManager ? $existingManager->email : null,
                        'is_active' => $existingManager ? $existingManager->is_active : true,
                        'order' => $existing ? $existing->order : (BookingManager::query()->max('order') ?? 0) + 1,
                    ]
                );
                
                if ($wasUpdated) {
                    $this->info("✅ Обновлен менеджер ID {$oldId}: {$mappedData['name']} (из маппинга)");
                    $updated++;
                } else {
                    $this->info("✅ Создан менеджер ID {$oldId}: {$mappedData['name']} (из маппинга)");
                    $createdFromMapping++;
                }
            } else {
                $maxOrder = BookingManager::query()->max('order') ?? 0;
                
                BookingManager::updateOrCreate(
                    ['id' => $oldId],
                    [
                        'name' => "Менеджер {$oldId}",
                        'phone' => null,
                        'email' => null,
                        'is_active' => false,
                        'order' => $maxOrder + 1,
                    ]
                );
                
                $this->warn("⚠️  Создан менеджер ID {$oldId} с именем 'Менеджер {$oldId}' (is_active=false) - требуется ручное исправление");
                $skipped++;
            }
        }

        $this->newLine();
        $this->info("=== Итоги ===");
        $this->info("Создано из managers: {$created}");
        $this->info("Создано из маппинга: {$createdFromMapping}");
        $this->info("Обновлено: {$updated}");
        $this->info("Создано с дефолтным именем (требует исправления): {$skipped}");

        if ($skipped > 0) {
            $this->newLine();
            $this->warn('⚠️  Для следующих ID не найдено соответствие:');
            foreach ($idsToProcess as $id) {
                if (!$managers->has($id) && !isset($nameMapping[$id])) {
                    $this->line("  - ID {$id}: требуется указать имя вручную в админке");
                }
            }
        }

        return Command::SUCCESS;
    }

    private function getOldToNewNameMapping(): array
    {
        $baseManagers = BookingManager::query()
            ->whereIn('id', [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11])
            ->orderBy('id')
            ->get(['id', 'name', 'phone'])
            ->keyBy('id');

        return [
            6 => [
                'name' => $baseManagers->get(6)?->name ?? 'Наталья О',
                'phone' => $baseManagers->get(6)?->phone ?? '+7 953 832-56-06'
            ],
            17 => [
                'name' => $baseManagers->get(1)?->name ?? 'Екатерина Т',
                'phone' => $baseManagers->get(1)?->phone ?? '+7-927-771-20-21'
            ],
            19 => [
                'name' => $baseManagers->get(2)?->name ?? 'Ольга Т',
                'phone' => $baseManagers->get(2)?->phone ?? '79171338697'
            ],
            21 => [
                'name' => $baseManagers->get(3)?->name ?? 'Анна Т',
                'phone' => $baseManagers->get(3)?->phone ?? '79397550591'
            ],
            22 => [
                'name' => $baseManagers->get(4)?->name ?? 'Екатерина Я',
                'phone' => $baseManagers->get(4)?->phone ?? '+7 961 162-39-41'
            ],
            23 => [
                'name' => $baseManagers->get(5)?->name ?? 'Нина Я',
                'phone' => $baseManagers->get(5)?->phone ?? '+7 920 656-46-01'
            ],
            25 => [
                'name' => $baseManagers->get(6)?->name ?? 'Наталья О',
                'phone' => $baseManagers->get(6)?->phone ?? '+7 953 832-56-06'
            ],
            26 => [
                'name' => $baseManagers->get(7)?->name ?? 'Милена О',
                'phone' => $baseManagers->get(7)?->phone ?? '+7 903 367-27-10'
            ],
            27 => [
                'name' => $baseManagers->get(8)?->name ?? 'Ирина',
                'phone' => $baseManagers->get(8)?->phone ?? '22222222222'
            ],
            28 => [
                'name' => $baseManagers->get(9)?->name ?? 'Эльвира Т',
                'phone' => $baseManagers->get(9)?->phone ?? '+79297147234'
            ],
            29 => [
                'name' => $baseManagers->get(9)?->name ?? 'Эльвира Т',
                'phone' => $baseManagers->get(9)?->phone ?? '+79297147234'
            ],
            30 => [
                'name' => $baseManagers->get(10)?->name ?? 'Наталья Т',
                'phone' => $baseManagers->get(10)?->phone ?? '+79198031303'
            ],
            33 => [
                'name' => $baseManagers->get(11)?->name ?? 'Глеб',
                'phone' => $baseManagers->get(11)?->phone ?? '79649664156'
            ],
        ];
    }
}

