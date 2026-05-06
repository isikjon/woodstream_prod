<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;

class CheckBotProducts extends Command
{
    protected $signature = 'bot:check-products';
    
    protected $description = 'Проверить сколько товаров должно быть в боте';

    public function handle()
    {
        // Условия такие же как в боте (database.py)
        // WHERE status = 1 AND online = 1 AND availability IN (7, 9, 10)
        
        $query = OldProduct::where('status', 1)
            ->where('online', 1)
            ->whereIn('availability', [7, 9, 10]);
        
        $total = $query->count();
        
        $this->info("=== ТОВАРЫ ДЛЯ БОТА ===");
        $this->info("Условия: status=1 AND online=1 AND availability IN (7, 9, 10)");
        $this->newLine();
        
        $this->info("Всего товаров: {$total}");
        $this->newLine();
        
        // Разбивка по статусам
        $byStatus = [
            7 => $query->clone()->where('availability', 7)->count(),
            9 => $query->clone()->where('availability', 9)->count(),
            10 => $query->clone()->where('availability', 10)->count(),
        ];
        
        $this->table(
            ['Статус', 'Количество'],
            [
                ['В наличии (7)', $byStatus[7]],
                ['Забронировано (9)', $byStatus[9]],
                ['Скоро в наличии (10)', $byStatus[10]],
            ]
        );
        
        $this->newLine();
        
        // Проверяем товар 25763
        $product25763 = OldProduct::where('id', 25763)
            ->where('status', 1)
            ->where('online', 1)
            ->whereIn('availability', [7, 9, 10])
            ->first();
        
        if ($product25763) {
            $this->info('✅ Товар 25763 (Витрина) должен быть в боте');
            $this->table(
                ['Поле', 'Значение'],
                [
                    ['ID', $product25763->id],
                    ['Артикул', $product25763->model ?? '—'],
                    ['Название', mb_substr($product25763->name ?? '—', 0, 50)],
                    ['Цена', number_format($product25763->price ?? 0, 0, ',', ' ') . ' ₽'],
                    ['Статус', $this->getStatusText($product25763->availability)],
                    ['Online', $product25763->online ? 'Да' : 'Нет'],
                ]
            );
        } else {
            $this->error('❌ Товар 25763 НЕ попадает в выборку бота!');
            
            $product = OldProduct::find(25763);
            if ($product) {
                $this->warn('Проверка товара 25763:');
                $this->table(
                    ['Поле', 'Значение', 'Требуется'],
                    [
                        ['status', $product->status ?? '—', '1'],
                        ['online', $product->online ? '1' : '0', '1'],
                        ['availability', $product->availability ?? '—', '7, 9 или 10'],
                    ]
                );
            }
        }
        
        $this->newLine();
        
        // Показываем последние 10 товаров которые должны быть в боте
        $recentProducts = $query->clone()
            ->orderBy('priority', 'desc')
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'model', 'name', 'price', 'availability', 'online']);
        
        if ($recentProducts->isNotEmpty()) {
            $this->info('Последние 10 товаров для бота:');
            $this->table(
                ['ID', 'Артикул', 'Название (первые 40 символов)', 'Цена', 'Статус', 'Online'],
                $recentProducts->map(function($p) {
                    return [
                        $p->id,
                        $p->model ?? '—',
                        mb_substr($p->name ?? '—', 0, 40),
                        number_format($p->price ?? 0, 0, ',', ' ') . ' ₽',
                        $this->getStatusText($p->availability),
                        $p->online ? 'Да' : 'Нет',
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
            10 => 'Скоро',
            8 => 'Под заказ',
            9 => 'Забронировано',
            11 => 'Реставрация',
            default => "Неизвестно ({$availability})",
        };
    }
}

