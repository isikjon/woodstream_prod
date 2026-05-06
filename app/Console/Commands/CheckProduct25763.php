<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;

class CheckProduct25763 extends Command
{
    protected $signature = 'product:check-25763';
    
    protected $description = 'Проверить состояние товара 25763 (Витрина в стиле венецианского барокко)';

    public function handle()
    {
        $product = OldProduct::find(25763);
        
        if (!$product) {
            $this->error('❌ Товар 25763 не найден в базе!');
            return Command::FAILURE;
        }
        
        $this->info('=== ИНФОРМАЦИЯ О ТОВАРЕ 25763 ===');
        $this->newLine();
        
        $this->table(
            ['Поле', 'Значение'],
            [
                ['ID', $product->id],
                ['Артикул', $product->model ?? '—'],
                ['Название', $product->name ?? '—'],
                ['Цена', number_format($product->price ?? 0, 0, ',', ' ') . ' ₽'],
                ['Статус (availability)', $this->getStatusText($product->availability)],
                ['Online', $product->online ? '✅ Да (1)' : '❌ Нет (0)'],
                ['Статус (status)', $product->status ?? '—'],
                ['Дата создания (created_at)', $product->created_at ? $product->created_at->format('d.m.Y H:i:s') : '—'],
                ['Дата обновления (updated_at)', $product->updated_at ? $product->updated_at->format('d.m.Y H:i:s') : '—'],
                ['Дата поступления (arrived_at)', $product->arrived_at ? $product->arrived_at->format('d.m.Y H:i:s') : '—'],
                ['Дата брони (booked_at)', $product->booked_at ? $product->booked_at->format('d.m.Y H:i:s') : '—'],
                ['Дата истечения брони (booked_expire)', $product->booked_expire ? $product->booked_expire->format('d.m.Y H:i:s') : '—'],
                ['Забронировано (booked_by)', $product->booked_by ?? '—'],
                ['Приоритет (priority)', $product->priority ?? '—'],
                ['Город (city_id)', $product->city_id ?? '—'],
                ['Страна (id_country)', $product->id_country ?? '—'],
            ]
        );
        
        $this->newLine();
        $this->info('=== ПРОБЛЕМЫ ===');
        
        $problems = [];
        
        // Проверка даты создания vs обновления
        if ($product->created_at && $product->updated_at) {
            $daysDiff = $product->created_at->diffInDays($product->updated_at);
            if ($daysDiff > 30 && $product->updated_at->isToday()) {
                $problems[] = "⚠️  Товар создан давно ({$product->created_at->format('d.m.Y')}), но обновлен сегодня - это может быть причиной того что он показывается как 'сегодня добавленный'";
            }
        }
        
        // Проверка online статуса
        if (!$product->online && $product->availability == 9) {
            $problems[] = "⚠️  Товар забронирован (availability=9), но online=0 - это правильно";
        } elseif (!$product->online && $product->availability != 9 && $product->availability != 5) {
            $problems[] = "⚠️  Товар должен быть online=1 для бота, но сейчас online=0";
        }
        
        // Проверка цены
        if ($product->price != 360000) {
            $problems[] = "⚠️  Цена товара: {$product->price}, ожидается: 360000";
        }
        
        if (empty($problems)) {
            $this->info('✅ Явных проблем не обнаружено');
        } else {
            foreach ($problems as $problem) {
                $this->warn($problem);
            }
        }
        
        $this->newLine();
        $this->info('=== РЕКОМЕНДАЦИИ ===');
        
        if ($product->updated_at && $product->updated_at->isToday() && $product->created_at && !$product->created_at->isToday()) {
            $this->comment('💡 Проблема: updated_at обновился сегодня (вероятно после включения online=1), из-за чего старая админка показывает товар как "сегодня добавленный"');
            $this->comment('💡 Решение: Нужно восстановить старый updated_at из бэкапа или игнорировать это в старой админке');
        }
        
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

