<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'production';

    public function up(): void
    {
        Schema::connection($this->connection)->create('price_snapshots', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->decimal('percent', 8, 2);
            $table->json('filters');
            $table->boolean('include_online')->default(true);
            $table->unsignedInteger('affected_count')->default(0);
            $table->string('status', 32)->default('applied');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('price_snapshot_items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('snapshot_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('special', 12, 2)->nullable();
            $table->timestamps();
            $table->index('snapshot_id');
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('price_snapshot_items');
        Schema::connection($this->connection)->dropIfExists('price_snapshots');
    }
};

