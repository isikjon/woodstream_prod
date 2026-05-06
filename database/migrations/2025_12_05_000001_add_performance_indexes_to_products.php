<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'production';

    public function up(): void
    {
        $indexes = [
            'products' => [
                'idx_products_availability' => ['availability'],
                'idx_products_online' => ['online'],
                'idx_products_booked_by' => ['booked_by'],
                'idx_products_city_id' => ['city_id'],
                'idx_products_created_at' => ['created_at'],
                'idx_products_id_desc' => ['id'],
                'idx_products_list_page' => ['id', 'availability', 'online'],
            ],
        ];

        foreach ($indexes as $table => $tableIndexes) {
            foreach ($tableIndexes as $indexName => $columns) {
                $exists = DB::connection($this->connection)
                    ->select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$indexName]);
                
                if (empty($exists)) {
                    $columnList = implode(', ', $columns);
                    DB::connection($this->connection)
                        ->statement("CREATE INDEX {$indexName} ON {$table} ({$columnList})");
                }
            }
        }
    }

    public function down(): void
    {
        $indexes = [
            'products' => [
                'idx_products_availability',
                'idx_products_online',
                'idx_products_booked_by',
                'idx_products_city_id',
                'idx_products_created_at',
                'idx_products_id_desc',
                'idx_products_list_page',
            ],
        ];

        foreach ($indexes as $table => $tableIndexes) {
            foreach ($tableIndexes as $indexName) {
                $exists = DB::connection($this->connection)
                    ->select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$indexName]);
                
                if (!empty($exists)) {
                    DB::connection($this->connection)
                        ->statement("DROP INDEX {$indexName} ON {$table}");
                }
            }
        }
    }
};
