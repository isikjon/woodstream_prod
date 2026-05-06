<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'production';

    public function up(): void
    {
        if (Schema::connection($this->connection)->hasTable('product_page_views')) {
            return;
        }

        Schema::connection($this->connection)->create('product_page_views', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->timestamp('viewed_at');

            // Индекс для быстрого подсчёта за 6 месяцев по товару
            $table->index(['product_id', 'viewed_at'], 'ppv_product_viewed');
            // Индекс для очистки старых записей (если когда-то понадобится)
            $table->index('viewed_at', 'ppv_viewed_at');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('product_page_views');
    }
};
