<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('production')->create('duty_managers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('instagram')->nullable();
            $table->string('telegram')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('order')->default(0);
            $table->timestamps();
            
            $table->index(['is_active', 'order']);
        });

        Schema::connection('production')->create('duty_manager_schedules', function (Blueprint $table) {
            $table->id();
            $table->date('duty_date');
            $table->foreignId('duty_manager_id')->constrained('duty_managers')->onDelete('cascade');
            $table->boolean('is_current')->default(false);
            $table->timestamps();
            
            $table->unique('duty_date');
            $table->index(['duty_date', 'is_current']);
        });
    }

    public function down(): void
    {
        Schema::connection('production')->dropIfExists('duty_manager_schedules');
        Schema::connection('production')->dropIfExists('duty_managers');
    }
};

