<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;

class FixProductsOnline extends Command
{
    protected $signature = 'products:fix-online 
                            {--check : Only check, do not update}
                            {--force : Force update without confirmation}
                            {--recent : Fix only recent products (last 7 days)}';
    
    protected $description = 'Включить online для новых товаров которые должны быть видны боту';

    public function handle()
    {
        $query = OldProduct::where('online', 0);
        
        if ($this->option('recent')) {
            $query->where('created_at', '>=', now()->subDays(7));
            $this->info('Режим: только товары за последние 7 дней');
        }
        
        // Товары которые должны быть online:
        // - availability != 9 (не забронированные)
        // - availability != 5 (не проданные) 
        $query->where('availability', '!=', 9)
              ->where('availability', '!=', 5);
        
        $products = $query->get();
        
        if ($products->isEmpty()) {
            $this->info('✅ Нет товаров для исправления');
            return Command::SUCCESS;
        }
        
        $this->info("=== НАЙДЕНО ТОВАРОВ: {$products->count()} ===");
        
        $this->table(
            ['ID', 'Артикул', 'Название', 'Цена', 'Статус', 'Online', 'Создан'],
            $products->take(20)->map(function($p) {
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
        
        if ($products->count() > 20) {
            $this->info("... и еще " . ($products->count() - 20) . " товаров");
        }
        
        if ($this->option('check')) {
            $this->info('Режим проверки. Изменений не внесено.');
            return Command::SUCCESS;
        }
        
        if (!$this->option('force')) {
            if (!$this->confirm("Включить online для {$products->count()} товаров?", true)) {
                $this->info('Отменено.');
                return Command::SUCCESS;
            }
        }
        
        $this->info('Включение online для товаров...');
        
        $updated = $query->update(['online' => 1]);
        
        $this->info("✅ Обновлено товаров: {$updated}");
        
        // Проверяем результат
        $this->newLine();
        $this->info('=== ПРОВЕРКА РЕЗУЛЬТАТА ===');
        
        $available = OldProduct::where('availability', '!=', 9)
            ->where('online', 1)
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get(['id', 'model', 'name', 'price', 'availability', 'online', 'created_at']);
        
        if ($available->isEmpty()) {
            $this->warn('Странно, товары все еще не видны');
        } else {
            $this->info('Товары доступные для бота:');
            $this->table(
                ['ID', 'Артикул', 'Название', 'Цена', 'Статус', 'Online', 'Создан'],
                $available->map(function($p) {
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
        }
        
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

