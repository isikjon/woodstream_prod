<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('duty_manager_schedules')) {
            return;
        }

        $duplicates = DB::table('duty_manager_schedules')
            ->select('duty_date', DB::raw('COUNT(*) as total'), DB::raw('MIN(id) as keep_id'))
            ->groupBy('duty_date')
            ->having('total', '>', 1)
            ->get();

        foreach ($duplicates as $duplicate) {
            DB::table('duty_manager_schedules')
                ->where('duty_date', $duplicate->duty_date)
                ->where('id', '<>', $duplicate->keep_id)
                ->delete();
        }

        Schema::table('duty_manager_schedules', function (Blueprint $table) {
            $table->unique('duty_date', 'duty_manager_schedules_duty_date_unique');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('duty_manager_schedules')) {
            return;
        }

        Schema::table('duty_manager_schedules', function (Blueprint $table) {
            $table->dropUnique('duty_manager_schedules_duty_date_unique');
        });
    }
};
