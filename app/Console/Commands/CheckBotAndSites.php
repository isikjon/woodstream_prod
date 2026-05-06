<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CheckBotAndSites extends Command
{
    protected $signature = 'check:bot-sites 
                            {--recent : Show only recent products (last 7 days)}
                            {--structure : Show database structure}';
    
    protected $description = 'Проверить структуру БД для бота и второго сайта';

    public function handle()
    {
        $connection = 'production';
        
        $this->info('=== ПРОВЕРКА СТРУКТУРЫ БД ДЛЯ БОТА И САЙТОВ ===');
        $this->newLine();
        
        // 1. Проверяем индексы
        $this->info('1. ИНДЕКСЫ ТАБЛИЦЫ PRODUCTS:');
        try {
            $indexes = DB::connection($connection)->select('SHOW INDEX FROM products');
            $this->table(
                ['Key_name', 'Column_name', 'Non_unique', 'Seq_in_index'],
                collect($indexes)->map(function($idx) {
                    return [
                        $idx->Key_name,
                        $idx->Column_name,
                        $idx->Non_unique,
                        $idx->Seq_in_index,
                    ];
                })
            );
        } catch (\Exception $e) {
            $this->error('Ошибка получения индексов: ' . $e->getMessage());
        }
        
        $this->newLine();
        
        // 2. Проверяем последние товары
        $this->info('2. ПОСЛЕДНИЕ 10 ТОВАРОВ (по ID DESC):');
        try {
            $products = OldProduct::orderBy('id', 'desc')
                ->limit(10)
                ->get(['id', 'model', 'name', 'price', 'availability', 'online', 'created_at']);
            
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
        } catch (\Exception $e) {
            $this->error('Ошибка получения товаров: ' . $e->getMessage());
        }
        
        $this->newLine();
        
        // 3. Проверяем товары за последние 7 дней
        if ($this->option('recent')) {
            $this->info('3. ТОВАРЫ ЗА ПОСЛЕДНИЕ 7 ДНЕЙ:');
            try {
                $recent = OldProduct::where('created_at', '>=', now()->subDays(7))
                    ->orderBy('created_at', 'desc')
                    ->get(['id', 'model', 'name', 'price', 'availability', 'online', 'created_at']);
                
                if ($recent->isEmpty()) {
                    $this->warn('Нет товаров за последние 7 дней');
                } else {
                    $this->table(
                        ['ID', 'Артикул', 'Название', 'Цена', 'Статус', 'Online', 'Создан'],
                        $recent->map(function($p) {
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
            } catch (\Exception $e) {
                $this->error('Ошибка получения новых товаров: ' . $e->getMessage());
            }
            
            $this->newLine();
        }
        
        // 4. Проверяем товары доступные для бота
        $this->info('4. ТОВАРЫ ДОСТУПНЫЕ ДЛЯ БОТА (availability != 9, online = 1):');
        try {
            $available = OldProduct::where('availability', '!=', 9)
                ->where('online', 1)
                ->orderBy('id', 'desc')
                ->limit(10)
                ->get(['id', 'model', 'name', 'price', 'availability', 'created_at']);
            
            $this->table(
                ['ID', 'Артикул', 'Название', 'Цена', 'Статус', 'Создан'],
                $available->map(function($p) {
                    return [
                        $p->id,
                        $p->model ?? '—',
                        mb_substr($p->name, 0, 40) . (mb_strlen($p->name) > 40 ? '...' : ''),
                        number_format($p->price, 0, ',', ' ') . ' ₽',
                        $this->getStatusText($p->availability),
                        $p->created_at ? $p->created_at->format('d.m.Y H:i') : '—',
                    ];
                })
            );
        } catch (\Exception $e) {
            $this->error('Ошибка получения доступных товаров: ' . $e->getMessage());
        }
        
        $this->newLine();
        
        // 5. Проверяем структуру таблицы
        if ($this->option('structure')) {
            $this->info('5. СТРУКТУРА ТАБЛИЦЫ PRODUCTS:');
            try {
                $columns = Schema::connection($connection)->getColumnListing('products');
                $this->info('Колонки (' . count($columns) . '): ' . implode(', ', $columns));
            } catch (\Exception $e) {
                $this->error('Ошибка получения структуры: ' . $e->getMessage());
            }
        }
        
        // 6. Проверяем товар 25763
        $this->newLine();
        $this->info('6. ТОВАР 25763 (Арт-И24719):');
        try {
            $product = OldProduct::find(25763);
            if ($product) {
                $this->table(
                    ['Поле', 'Значение'],
                    [
                        ['ID', $product->id],
                        ['Артикул', $product->model ?? '—'],
                        ['Название', $product->name],
                        ['Цена', number_format($product->price, 0, ',', ' ') . ' ₽'],
                        ['Спец. цена', $product->special ? number_format($product->special, 0, ',', ' ') . ' ₽' : '—'],
                        ['Статус', $this->getStatusText($product->availability)],
                        ['Online', $product->online ? 'Да' : 'Нет'],
                        ['Забронирован', $product->booked_by ? 'Да' : 'Нет'],
                        ['Дата создания', $product->created_at ? $product->created_at->format('d.m.Y H:i') : '—'],
                        ['Обновлен', $product->updated_at ? $product->updated_at->format('d.m.Y H:i') : '—'],
                    ]
                );
            } else {
                $this->warn('Товар не найден');
            }
        } catch (\Exception $e) {
            $this->error('Ошибка получения товара 25763: ' . $e->getMessage());
        }
        
        $this->newLine();
        $this->info('=== РЕКОМЕНДАЦИИ ===');
        $this->line('1. Проверьте индексы - возможно бот использует старый индекс');
        $this->line('2. Проверьте последние товары - возможно бот не видит новые из-за фильтров');
        $this->line('3. Проверьте что бот использует правильную БД (production connection)');
        $this->line('4. Для provintag.ru проверьте WordPress плагины синхронизации');
        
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

