<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('production')->create('page_contents', function (Blueprint $table) {
            $table->id();
            $table->string('page', 50)->index();
            $table->string('key', 100)->index();
            $table->text('value');
            $table->enum('type', ['text', 'textarea', 'html', 'image', 'url'])->default('text');
            $table->string('group', 50)->nullable()->index();
            $table->string('label', 255);
            $table->text('description')->nullable();
            $table->integer('order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->unique(['page', 'key']);
        });
    }

    public function down(): void
    {
        Schema::connection('production')->dropIfExists('page_contents');
    }
};

