<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\Manager;
use App\Models\DutyManager;
use App\Services\DutyRosterService;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Деактивируем Наталью в основной таблице менеджеров
        DB::table('managers')
            ->where('name', 'like', '%Наталья%')
            ->update(['is_active' => false]);

        // Деактивируем Наталью в таблице дежурных менеджеров
        DB::table('duty_managers')
            ->where('name', 'like', '%Наталья%')
            ->update(['is_active' => false]);

        // Сбрасываем кеш дежурств
        try {
            app(DutyRosterService::class)->clearCache();
        } catch (\Exception $e) {
            // Игнорируем ошибки при очистке кеша в миграции
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // При откате миграции ничего не делаем, 
        // так как это было разовое действие по требованию
    }
};
