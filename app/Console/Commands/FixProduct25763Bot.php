<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;

class FixProduct25763Bot extends Command
{
    protected $signature = 'product:fix-25763-bot {--check : Only check, do not update}';
    
    protected $description = 'Включить online=1 для товара 25763 чтобы он был виден в боте';

    public function handle()
    {
        $product = OldProduct::find(25763);
        
        if (!$product) {
            $this->error('❌ Товар 25763 не найден в базе!');
            return Command::FAILURE;
        }
        
        $this->info('=== ТОВАР 25763 ===');
        $this->table(
            ['Поле', 'Текущее значение'],
            [
                ['ID', $product->id],
                ['Артикул', $product->model ?? '—'],
                ['Название', $product->name ?? '—'],
                ['Цена', number_format($product->price ?? 0, 0, ',', ' ') . ' ₽'],
                ['Статус (availability)', $this->getStatusText($product->availability)],
                ['Online (текущее)', $product->online ? '✅ Да (1)' : '❌ Нет (0)'],
                ['Online (нужно)', '✅ Да (1) - для видимости в боте'],
            ]
        );
        
        $this->newLine();
        
        if ($product->online == 1) {
            $this->info('✅ Товар уже имеет online=1, ничего менять не нужно');
            return Command::SUCCESS;
        }
        
        if ($this->option('check')) {
            $this->warn('⚠️  Режим проверки. Товар нужно включить online=1 для видимости в боте.');
            return Command::SUCCESS;
        }
        
        if (!$this->confirm('Включить online=1 для товара 25763?', true)) {
            $this->info('Отменено.');
            return Command::SUCCESS;
        }
        
        $product->online = 1;
        $product->save();
        
        $this->info('✅ Товар 25763: online=1 включен');
        $this->info('💡 Теперь товар будет виден в боте (availability=9, online=1)');
        
        return Command::SUCCESS;
    }
    
    private function getStatusText($availability)
    {
        return match($availability) {
            7 => 'В наличии (7)',
            5 => 'Продан (5)',
            10 => 'Скоро в продаже (10)',
            8 => 'Под заказ (8)',
            9 => 'Забронировано (9)',
            11 => 'Под реставрацию (11)',
            default => "Неизвестно ({$availability})",
        };
    }
}

