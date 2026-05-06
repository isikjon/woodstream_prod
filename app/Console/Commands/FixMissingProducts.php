<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;

class FixMissingProducts extends Command
{
    protected $signature = 'products:fix-missing {--check : Только проверка}';
    protected $description = 'Восстанавливает online=1 для товаров которые потерялись при редактировании';

    public function handle()
    {
        $this->info('=== ПОИСК ПРОПАВШИХ ТОВАРОВ ===');
        $this->newLine();
        
        // Находим товары где online = 0 или NULL, но availability != 9 и != 5
        $missing = OldProduct::where(function($q) {
            $q->where('online', 0)->orWhereNull('online');
        })
        ->where('availability', '!=', 9)
        ->where('availability', '!=', 5)
        ->get();
        
        $this->info("Найдено пропавших товаров: " . $missing->count());
        
        if ($missing->isEmpty()) {
            $this->info('✅ Нет пропавших товаров');
            return Command::SUCCESS;
        }
        
        $this->table(
            ['ID', 'Артикул', 'Название', 'Online', 'Availability'],
            $missing->take(20)->map(fn($p) => [
                $p->id,
                $p->model,
                mb_substr($p->name, 0, 50),
                $p->online ? 'Да' : 'Нет',
                $p->availability,
            ])
        );
        
        if ($missing->count() > 20) {
            $this->warn("... и еще " . ($missing->count() - 20) . " товаров");
        }
        
        if ($this->option('check')) {
            $this->info('Режим проверки. Изменений не внесено.');
            return Command::SUCCESS;
        }
        
        if (!$this->confirm("Восстановить online=1 для {$missing->count()} товаров?", true)) {
            $this->info('Отменено.');
            return Command::SUCCESS;
        }
        
        $bar = $this->output->createProgressBar($missing->count());
        $bar->start();
        
        foreach ($missing as $product) {
            $product->online = 1;
            $product->save();
            $bar->advance();
        }
        
        $bar->finish();
        $this->newLine(2);
        
        $this->info("✅ Восстановлено товаров: " . $missing->count());
        
        return Command::SUCCESS;
    }
}

