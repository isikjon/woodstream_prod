<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductViewTracker
{
    public function record(int $productId): void
    {
        try {
            DB::connection('production')->table('product_page_views')->insert([
                'product_id' => $productId,
                'viewed_at'  => now(),
            ]);

            DB::connection('production')->table('products')
                ->where('id', $productId)
                ->increment('views_total');
        } catch (\Throwable $e) {
            Log::warning('[ProductViewTracker] Ошибка записи просмотра', [
                'product_id' => $productId,
                'error'      => $e->getMessage(),
            ]);
        }
    }
}
