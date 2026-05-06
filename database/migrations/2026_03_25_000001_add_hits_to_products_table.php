<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'production';

    public function up(): void
    {
        Schema::connection($this->connection)->table('products', function (Blueprint $table) {
            if (! Schema::connection($this->connection)->hasColumn('products', 'views_total')) {
                $table->unsignedBigInteger('views_total')->default(0);
            }
            if (! Schema::connection($this->connection)->hasColumn('products', 'views_6m')) {
                $table->unsignedBigInteger('views_6m')->default(0);
            }
            if (! Schema::connection($this->connection)->hasColumn('products', 'is_hit')) {
                $table->boolean('is_hit')->default(false)->index();
            }
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('products', function (Blueprint $table) {
            foreach (['is_hit', 'views_6m', 'views_total'] as $col) {
                if (Schema::connection($this->connection)->hasColumn('products', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
