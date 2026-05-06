<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;
use App\Models\ProductCategoryPriority;
use Illuminate\Support\Facades\DB;

class NormalizeProductPriorities extends Command
{
    protected $signature = 'products:normalize-priorities';
    
    protected $description = 'Нормализует приоритеты всех товаров: устанавливает priority = id';

    public function handle()
    {
        $this->info('Начинаем нормализацию приоритетов товаров...');
        
        DB::connection('production')->beginTransaction();
        
        try {
            $totalProducts = OldProduct::count();
            $this->info("Всего товаров: {$totalProducts}");
            
            $bar = $this->output->createProgressBar($totalProducts);
            $bar->start();
            
            $processed = 0;
            $chunkSize = 100;
            
            OldProduct::chunk($chunkSize, function ($products) use (&$processed, $bar) {
                foreach ($products as $product) {
                    $priority = $product->id;
                    $availability = $product->availability ?? 7;
                    
                    // Обновляем priority в таблице products
                    $product->priority = $priority;
                    $product->save();
                    
                    // Обновляем приоритет для всех категорий товара
                    $categories = $product->categories;
                    foreach ($categories as $category) {
                        ProductCategoryPriority::updateOrCreate(
                            [
                                'id_product' => $product->id,
                                'id_category' => $category->id,
                                'availability' => $availability,
                            ],
                            [
                                'priority' => $priority,
                            ]
                        );
                    }
                    
                    // Обновляем приоритет для общего каталога
                    ProductCategoryPriority::updateOrCreate(
                        [
                            'id_product' => $product->id,
                            'id_category' => null,
                            'availability' => $availability,
                        ],
                        [
                            'priority' => $priority,
                        ]
                    );
                    
                    $processed++;
                    $bar->advance();
                }
            });
            
            $bar->finish();
            $this->newLine();
            
            DB::connection('production')->commit();
            
            $this->info("✅ Нормализация завершена! Обработано товаров: {$processed}");
            $this->info("Теперь приоритет = ID товара. Чем больше ID, тем выше товар в списке.");
            
        } catch (\Exception $e) {
            DB::connection('production')->rollBack();
            $this->error("❌ Ошибка: " . $e->getMessage());
            return 1;
        }
        
        return 0;
    }
}

