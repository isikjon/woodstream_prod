<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;

class FixNewProducts extends Command
{
    protected $signature = 'products:fix-new 
                            {--check : Only check, do not update}
                            {--force : Force update without confirmation}';
    
    protected $description = 'Включить online для конкретно новых товаров (ID >= 25760)';

    public function handle()
    {
        // Проверяем новые товары с ID >= 25760 (созданные 01.11.2025)
        $products = OldProduct::where('id', '>=', 25760)
            ->where('online', 0)
            ->where('availability', '!=', 9)
            ->where('availability', '!=', 5)
            ->get();
        
        if ($products->isEmpty()) {
            $this->info('✅ Все новые товары уже имеют online = 1');
            return Command::SUCCESS;
        }
        
        $this->info("=== НАЙДЕНО НОВЫХ ТОВАРОВ ДЛЯ ИСПРАВЛЕНИЯ: {$products->count()} ===");
        
        $this->table(
            ['ID', 'Артикул', 'Название', 'Цена', 'Статус', 'Online', 'Создан'],
            $products->map(function($p) {
                return [
                    $p->id,
                    $p->model ?? '—',
                    mb_substr($p->name, 0, 40) . (mb_strlen($p->name) > 40 ? '...' : ''),
                    number_format($p->price, 0, ',', ' ') . ' ₽',
                    $this->getStatusText($p->availability),
                    $p->online ? 'Да' : 'Нет',
                    $p->created_at ? $p->created_at->format('d.m.Y H:i') : '—',
                ];
            })
        );
        
        if ($this->option('check')) {
            $this->info('Режим проверки. Изменений не внесено.');
            return Command::SUCCESS;
        }
        
        if (!$this->option('force')) {
            if (!$this->confirm("Включить online для {$products->count()} новых товаров?", true)) {
                $this->info('Отменено.');
                return Command::SUCCESS;
            }
        }
        
        $this->info('Включение online для новых товаров...');
        
        $updated = OldProduct::where('id', '>=', 25760)
            ->where('online', 0)
            ->where('availability', '!=', 9)
            ->where('availability', '!=', 5)
            ->update(['online' => 1]);
        
        $this->info("✅ Обновлено новых товаров: {$updated}");
        
        // Проверяем результат
        $this->newLine();
        $this->info('=== ПРОВЕРКА НОВЫХ ТОВАРОВ ===');
        
        $newProducts = OldProduct::where('id', '>=', 25760)
            ->orderBy('id', 'desc')
            ->limit(15)
            ->get(['id', 'model', 'name', 'price', 'availability', 'online', 'created_at']);
        
        $this->table(
            ['ID', 'Артикул', 'Название', 'Цена', 'Статус', 'Online', 'Создан'],
            $newProducts->map(function($p) {
                return [
                    $p->id,
                    $p->model ?? '—',
                    mb_substr($p->name, 0, 40) . (mb_strlen($p->name) > 40 ? '...' : ''),
                    number_format($p->price, 0, ',', ' ') . ' ₽',
                    $this->getStatusText($p->availability),
                    $p->online ? 'Да' : 'Нет',
                    $p->created_at ? $p->created_at->format('d.m.Y H:i') : '—',
                ];
            })
        );
        
        return Command::SUCCESS;
    }
    
    private function getStatusText($availability)
    {
        return match($availability) {
            7 => 'В наличии',
            5 => 'Продан',
            10 => 'Скоро в продаже',
            8 => 'Под заказ',
            9 => 'Забронировано',
            11 => 'Под реставрацию',
            default => "Неизвестно ({$availability})",
        };
    }
}

