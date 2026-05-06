<?php

namespace App\Observers;

use App\Models\OldProduct;
use App\Models\ProductCategoryPriority;
use Illuminate\Support\Facades\DB;

class ProductPriorityObserver
{
    public function created(OldProduct $product): void
    {
        $this->assignPriorityForNewProduct($product);
    }

    public function updated(OldProduct $product): void
    {
        if ($product->wasChanged('availability')) {
            $oldAvailability = $product->getOriginal('availability');
            $newAvailability = $product->availability;
            
            $this->handleStatusChange($product, $oldAvailability, $newAvailability);
        }
    }

    protected function assignPriorityForNewProduct(OldProduct $product): void
    {
        // Простая система: priority = id (чем больше ID, тем выше приоритет)
        DB::connection('production')->beginTransaction();
        try {
            $priority = $product->id;
            $product->priority = $priority;
            $product->save();

            $this->assignCategoryPriorities($product, $priority);

            DB::connection('production')->commit();
        } catch (\Exception $e) {
            DB::connection('production')->rollBack();
            $product->priority = $product->id;
            $product->save();
        }
    }

    protected function handleStatusChange(OldProduct $product, $oldAvailability, $newAvailability): void
    {
        // При смене статуса просто обновляем приоритет = id
        DB::connection('production')->beginTransaction();
        try {
            $priority = $product->id;
            $categories = $product->categories;

            foreach ($categories as $category) {
                ProductCategoryPriority::updateOrCreate(
                    [
                        'id_product' => $product->id,
                        'id_category' => $category->id,
                        'availability' => $newAvailability,
                    ],
                    [
                        'priority' => $priority,
                    ]
                );
            }

            ProductCategoryPriority::updateOrCreate(
                [
                    'id_product' => $product->id,
                    'id_category' => null,
                    'availability' => $newAvailability,
                ],
                [
                    'priority' => $priority,
                ]
            );

            DB::connection('production')->commit();
        } catch (\Exception $e) {
            DB::connection('production')->rollBack();
        }
    }

    protected function assignCategoryPriorities(OldProduct $product, $basePriority): void
    {
        $categories = $product->categories;
        $availability = $product->availability;

        foreach ($categories as $category) {
            ProductCategoryPriority::updateOrCreate(
                [
                    'id_product' => $product->id,
                    'id_category' => $category->id,
                    'availability' => $availability,
                ],
                [
                    'priority' => $basePriority,
                ]
            );
        }

        ProductCategoryPriority::updateOrCreate(
            [
                'id_product' => $product->id,
                'id_category' => null,
                'availability' => $availability,
            ],
            [
                'priority' => $basePriority,
            ]
        );
    }
}

