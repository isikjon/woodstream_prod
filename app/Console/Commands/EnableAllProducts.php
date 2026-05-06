<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;
use Illuminate\Support\Facades\DB;

class EnableAllProducts extends Command
{
    protected $signature = 'products:enable-all';
    protected $description = 'Включает отображение всех товаров на сайте (устанавливает online = true)';

    public function handle()
    {
        $this->info('Включение всех товаров на сайте...');
        
        try {
            $updated = DB::connection('production')
                ->table('products')
                ->where('online', false)
                ->orWhereNull('online')
                ->update(['online' => true]);
            
            $this->info("Обновлено товаров: {$updated}");
            $this->info('Готово! Все товары теперь отображаются на сайте.');
            
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Ошибка: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}

