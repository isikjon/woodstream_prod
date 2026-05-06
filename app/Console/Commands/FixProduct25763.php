<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;

class FixProduct25763 extends Command
{
    protected $signature = 'product:fix-25763 {--check : Only check, do not update} {--force : Force update without confirmation}';
    
    protected $description = 'Исправить товар 25763 (Арт-И24719): цена 360000, статус, фотки';

    public function handle()
    {
        $product = OldProduct::find(25763);
        
        if (!$product) {
            $this->error('Товар с ID 25763 не найден!');
            return Command::FAILURE;
        }
        
        $this->info("=== ТОВАР НАЙДЕН ===");
        $this->table(
            ['Поле', 'Значение'],
            [
                ['ID', $product->id],
                ['Артикул', $product->model ?? '—'],
                ['Название', $product->name],
                ['Текущая цена', number_format($product->price, 0, ',', ' ') . ' ₽'],
                ['Спец. цена', $product->special ? number_format($product->special, 0, ',', ' ') . ' ₽' : '—'],
                ['Статус', $this->getStatusText($product->availability)],
                ['Забронирован', $product->booked_by ? 'Да' : 'Нет'],
                ['Аватар', $product->avatar ?: '—'],
                ['Фото в галерее', is_array($product->images) ? count($product->images) : 0],
            ]
        );
        
        if ($this->option('check')) {
            $this->info('Режим проверки. Изменений не внесено.');
            return Command::SUCCESS;
        }
        
        // Проверяем что нужно исправить
        $needsPriceFix = $product->price != 360000;
        $needsStatusFix = $product->availability != 9;
        $needsBookingFix = !$product->booked_at;
        
        if (!$needsPriceFix && !$needsStatusFix && !$needsBookingFix) {
            $this->info('✅ Товар уже в правильном состоянии!');
            return Command::SUCCESS;
        }
        
        $this->warn('=== НАЙДЕНЫ РАЗЛИЧИЯ ===');
        if ($needsPriceFix) {
            $this->warn("Цена: текущая {$product->price} → должна быть 360000");
        }
        if ($needsStatusFix) {
            $this->warn("Статус: текущий {$this->getStatusText($product->availability)} → должен быть Забронировано");
        }
        if ($needsBookingFix) {
            $this->warn("Дата бронирования не установлена");
        }
        
        if (!$this->option('force')) {
            if (!$this->confirm('Продолжить исправление?', true)) {
                $this->info('Отменено.');
                return Command::SUCCESS;
            }
        }
        
        // Создаем бэкап
        $this->info('Создание бэкапа...');
        $backup = [
            'id' => $product->id,
            'price' => $product->price,
            'availability' => $product->availability,
            'booked_at' => $product->booked_at,
            'booked_expire' => $product->booked_expire,
        ];
        
        // Исправляем
        $this->info('Применение исправлений...');
        
        $product->price = 360000;
        
        if ($needsStatusFix) {
            $product->availability = 9; // Забронировано
        }
        
        if ($needsBookingFix) {
            $product->booked_at = $product->booked_at ?: now();
            $product->booked_expire = $product->booked_expire ?: now()->addDays(4);
        }
        
        $product->save();
        
        $this->info('✅ Исправления применены!');
        
        // Показываем что стало
        $product->refresh();
        $this->info("=== ПОСЛЕ ИСПРАВЛЕНИЯ ===");
        $this->table(
            ['Поле', 'Значение'],
            [
                ['ID', $product->id],
                ['Цена', number_format($product->price, 0, ',', ' ') . ' ₽'],
                ['Статус', $this->getStatusText($product->availability)],
                ['Дата брони', $product->booked_at ? $product->booked_at->format('d.m.Y H:i') : '—'],
                ['Бронь до', $product->booked_expire ? $product->booked_expire->format('d.m.Y H:i') : '—'],
            ]
        );
        
        $this->warn('=== БЭКАП ===');
        $this->warn('Для отката:');
        $this->line("UPDATE products SET price={$backup['price']}, availability={$backup['availability']} WHERE id=25763;");
        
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

