<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;

class ResetPriorities extends Command
{
    protected $signature = 'products:reset-priorities {--check : Только проверка}';
    protected $description = 'Сброс приоритетов товаров: самые новые получают 35, 34, 33... вниз по дате';

    public function handle()
    {
        $this->info('=== СБРОС ПРИОРИТЕТОВ ТОВАРОВ ===');
        $this->newLine();
        
        if ($this->option('check')) {
            $this->checkCurrentState();
            return Command::SUCCESS;
        }
        
        if (!$this->confirm('Сбросить приоритеты для всех товаров? Самые новые получат приоритет 35, 34, 33... и так далее вниз', true)) {
            $this->info('Отменено.');
            return Command::SUCCESS;
        }
        
        $this->info('Сброс приоритетов...');
        $this->newLine();
        
        \DB::beginTransaction();
        try {
            // Получаем все товары, отсортированные по ID (новые первыми = БОЛЬШИЕ ID)
            $products = OldProduct::orderBy('id', 'desc')->get();
            $total = $products->count();
            
            $this->info("Всего товаров: " . number_format($total, 0, ',', ' '));
            $this->info("Самый новый ID: " . $products->first()->id);
            $this->info("Самый старый ID: " . $products->last()->id);
            $this->newLine();
            
            $bar = $this->output->createProgressBar($total);
            $bar->start();
            
            $currentPriority = 35;
            $counters = [
                '35-30' => 0,
                '29-20' => 0,
                '19-10' => 0,
                '9-2' => 0,
                '1' => 0,
                'порядковые' => 0,
            ];
            
            foreach ($products as $index => $product) {
                $rowNumber = $index + 1;  // 1, 2, 3, 4...
                
                // Первые 35 товаров получают priority 35, 34, 33... 1
                if ($rowNumber <= 35) {
                    $product->priority = 36 - $rowNumber;  // 1→35, 2→34, 3→33...
                    
                    // Статистика
                    if ($product->priority >= 30) $counters['35-30']++;
                    elseif ($product->priority >= 20) $counters['29-20']++;
                    elseif ($product->priority >= 10) $counters['19-10']++;
                    elseif ($product->priority >= 2) $counters['9-2']++;
                    elseif ($product->priority == 1) $counters['1']++;
                } else {
                    // Остальные получают порядковый номер (36, 37, 38...)
                    $product->priority = $rowNumber;
                    $counters['порядковые']++;
                }
                
                $product->save();
                $bar->advance();
            }
            
            $bar->finish();
            $this->newLine(2);
            
            \DB::commit();
            
            $this->info('✅ Приоритеты успешно сброшены!');
            $this->newLine();
            
            $this->table(
                ['Диапазон приоритетов', 'Количество товаров'],
                [
                    ['35-30 (топ)', number_format($counters['35-30'], 0, ',', ' ')],
                    ['29-20', number_format($counters['29-20'], 0, ',', ' ')],
                    ['19-10', number_format($counters['19-10'], 0, ',', ' ')],
                    ['9-2', number_format($counters['9-2'], 0, ',', ' ')],
                    ['1', number_format($counters['1'], 0, ',', ' ')],
                    ['Порядковые (>1)', number_format($counters['порядковые'], 0, ',', ' ')],
                ]
            );
            
            $this->newLine();
            $this->info('📋 Примеры товаров после сброса:');
            $this->table(
                ['Приоритет', 'ID', 'Название'],
                OldProduct::orderBy('priority', 'desc')
                    ->orderBy('id', 'desc')
                    ->limit(10)
                    ->get()
                    ->map(fn($p) => [
                        $p->priority,
                        $p->id,
                        mb_substr($p->name, 0, 50)
                    ])
            );
            
        } catch (\Exception $e) {
            \DB::rollBack();
            $this->error('❌ Ошибка при сбросе приоритетов: ' . $e->getMessage());
            return Command::FAILURE;
        }
        
        return Command::SUCCESS;
    }
    
    protected function checkCurrentState()
    {
        $this->info('📊 ТЕКУЩЕЕ СОСТОЯНИЕ ПРИОРИТЕТОВ:');
        $this->newLine();
        
        $stats = [
            'total' => OldProduct::count(),
            'priority_0' => OldProduct::where('priority', 0)->count(),
            'priority_1_35' => OldProduct::whereBetween('priority', [1, 35])->count(),
            'priority_35' => OldProduct::where('priority', 35)->count(),
            'priority_above_35' => OldProduct::where('priority', '>', 35)->count(),
        ];
        
        $this->table(
            ['Параметр', 'Значение'],
            [
                ['Всего товаров', number_format($stats['total'], 0, ',', ' ')],
                ['С priority = 0', number_format($stats['priority_0'], 0, ',', ' ')],
                ['С priority 1-35', number_format($stats['priority_1_35'], 0, ',', ' ')],
                ['С priority = 35', number_format($stats['priority_35'], 0, ',', ' ')],
                ['С priority > 35', number_format($stats['priority_above_35'], 0, ',', ' ')],
            ]
        );
        
        if ($stats['priority_35'] > 100) {
            $this->warn('⚠️ ВНИМАНИЕ: Слишком много товаров с приоритетом 35!');
            $this->warn('Рекомендуется выполнить сброс.');
        }
        
        $this->newLine();
        $this->info('Для сброса приоритетов выполните:');
        $this->line('  php artisan products:reset-priorities');
    }
}

