<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RecalculateProductViews6m extends Command
{
    protected $signature = 'products:recalculate-views-6m
                            {--dry-run : Показать сколько строк будет затронуто без обновления}';

    protected $description = 'Пересчитать products.views_6m по журналу product_page_views за последние 6 месяцев';

    public function handle(): int
    {
        $conn = 'production';

        if (! Schema::connection($conn)->hasTable('product_page_views')) {
            $this->warn('Таблица product_page_views не существует. Выполните: php artisan migrate');
            return self::FAILURE;
        }

        if (! Schema::connection($conn)->hasColumn('products', 'views_6m')) {
            $this->warn('Колонка products.views_6m не существует. Выполните: php artisan migrate');
            return self::FAILURE;
        }

        $since = now()->subMonths(6)->startOfDay();

        if ($this->option('dry-run')) {
            $count = DB::connection($conn)
                ->table('product_page_views')
                ->where('viewed_at', '>=', $since)
                ->distinct('product_id')
                ->count('product_id');

            $this->info("--dry-run: уникальных товаров с просмотрами за 6 мес.: {$count}");
            $this->info("Окно: с {$since->toDateTimeString()}");
            return self::SUCCESS;
        }

        // UPDATE через JOIN: обновляем ВСЕ товары разом.
        // Товары без просмотров за 6 мес. получат views_6m = 0.
        $sql = <<<'SQL'
UPDATE `products` p
LEFT JOIN (
    SELECT `product_id`, COUNT(*) AS `cnt`
    FROM `product_page_views`
    WHERE `viewed_at` >= ?
    GROUP BY `product_id`
) v ON p.`id` = v.`product_id`
SET p.`views_6m` = COALESCE(v.`cnt`, 0)
SQL;

        $affected = DB::connection($conn)->update($sql, [$since]);

        $this->info("views_6m пересчитаны. Строк затронуто: {$affected}. Окно: с {$since->toDateTimeString()}");

        return self::SUCCESS;
    }
}
