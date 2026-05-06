<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        try {
            if (!Schema::connection('production')->hasTable('product_category_priorities')) {
                Schema::connection('production')->create('product_category_priorities', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('id_product');
                    $table->unsignedBigInteger('id_category')->nullable();
                    $table->integer('availability');
                    $table->integer('priority')->default(0);
                    $table->timestamps();
                    
                    $table->unique(['id_product', 'id_category', 'availability'], 'unique_product_category_status');
                    $table->index('id_product', 'idx_product');
                    $table->index('id_category', 'idx_category');
                    $table->index('availability', 'idx_availability');
                    $table->index('priority', 'idx_priority');
                    $table->index(['id_category', 'availability', 'priority'], 'idx_category_availability_priority');
                });
            }
        } catch (\Exception $e) {
            if (str_contains($e->getMessage(), "doesn't exist")) {
                throw new \Exception('Production database connection not configured. Please check your .env file.');
            }
            throw $e;
        }
    }

    public function down(): void
    {
        if (Schema::connection('production')->hasTable('product_category_priorities')) {
            Schema::connection('production')->dropIfExists('product_category_priorities');
        }
    }
};

