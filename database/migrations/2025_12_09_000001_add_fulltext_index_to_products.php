<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'production';

    public function up(): void
    {
        $exists = DB::connection($this->connection)
            ->select("SHOW INDEX FROM products WHERE Key_name = 'idx_products_fulltext_search'");
        
        if (empty($exists)) {
            DB::connection($this->connection)
                ->statement("ALTER TABLE products ADD FULLTEXT INDEX idx_products_fulltext_search (name, model)");
        }
    }

    public function down(): void
    {
        $exists = DB::connection($this->connection)
            ->select("SHOW INDEX FROM products WHERE Key_name = 'idx_products_fulltext_search'");
        
        if (!empty($exists)) {
            DB::connection($this->connection)
                ->statement("ALTER TABLE products DROP INDEX idx_products_fulltext_search");
        }
    }
};

