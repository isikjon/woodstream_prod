<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;

class SetAllProductsOnline extends Command
{
    protected $signature = 'products:set-all-online {--check : Только проверка без изменений}';
    protected $description = 'Устанавливает online=1 для всех товаров';

    public function handle()
    {
        $this->info('=== УСТАНОВКА online=1 ДЛЯ ВСЕХ ТОВАРОВ ===');
        $this->newLine();
        
        // Проверяем текущее состояние
        $total = OldProduct::count();
        $online1 = OldProduct::where('online', 1)->count();
        $online0 = OldProduct::where('online', 0)->count();
        $onlineNull = OldProduct::whereNull('online')->count();
        
        $this->table(
            ['Статус', 'Количество'],
            [
                ['Всего товаров', number_format($total, 0, ',', ' ')],
                ['online = 1', number_format($online1, 0, ',', ' ')],
                ['online = 0', number_format($online0, 0, ',', ' ')],
                ['online = NULL', number_format($onlineNull, 0, ',', ' ')],
            ]
        );
        
        $needUpdate = $online0 + $onlineNull;
        
        if ($needUpdate === 0) {
            $this->info('✅ Все товары уже имеют online = 1');
            return Command::SUCCESS;
        }
        
        $this->warn("Нужно обновить: {$needUpdate} товаров");
        
        if ($this->option('check')) {
            $this->info('Режим проверки. Изменений не внесено.');
            return Command::SUCCESS;
        }
        
        if (!$this->confirm("Установить online=1 для {$needUpdate} товаров?", true)) {
            $this->info('Отменено.');
            return Command::SUCCESS;
        }
        
        $this->info('Обновление...');
        
        $bar = $this->output->createProgressBar($needUpdate);
        $bar->start();
        
        // Обновляем товары пачками
        OldProduct::where(function($q) {
            $q->where('online', 0)->orWhereNull('online');
        })->chunk(1000, function($products) use ($bar) {
            foreach ($products as $product) {
                $product->online = 1;
                $product->save();
                $bar->advance();
            }
        });
        
        $bar->finish();
        $this->newLine(2);
        
        // Проверяем результат
        $this->info('=== РЕЗУЛЬТАТ ===');
        $online1After = OldProduct::where('online', 1)->count();
        $online0After = OldProduct::where('online', 0)->count();
        $onlineNullAfter = OldProduct::whereNull('online')->count();
        
        $this->table(
            ['Статус', 'Количество'],
            [
                ['online = 1', number_format($online1After, 0, ',', ' ')],
                ['online = 0', number_format($online0After, 0, ',', ' ')],
                ['online = NULL', number_format($onlineNullAfter, 0, ',', ' ')],
            ]
        );
        
        $this->info("✅ Обновлено товаров: " . number_format($needUpdate, 0, ',', ' '));
        
        return Command::SUCCESS;
    }
}

