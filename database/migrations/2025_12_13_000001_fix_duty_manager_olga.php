<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::connection('production')->hasTable('duty_managers') || !Schema::connection('production')->hasTable('duty_manager_schedules')) {
            return;
        }

        $connection = DB::connection('production');
        $today = Carbon::today()->toDateString();

        $managerId = $connection->table('duty_managers')->where('telegram', '@maksimowaov')->value('id');

        if (!$managerId) {
            $managerId = $connection->table('duty_managers')->insertGetId([
                'name' => 'Ольга',
                'phone' => '79171338697',
                'whatsapp' => '79171338697',
                'telegram' => '@maksimowaov',
                'is_active' => true,
                'order' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $connection->table('duty_managers')
                ->where('id', $managerId)
                ->update([
                    'phone' => '79171338697',
                    'whatsapp' => '79171338697',
                    'telegram' => '@maksimowaov',
                    'is_active' => true,
                    'order' => 1,
                    'updated_at' => now(),
                ]);
        }

        $connection->table('duty_manager_schedules')
            ->whereDate('duty_date', $today)
            ->update(['is_current' => false]);

        $connection->table('duty_manager_schedules')->updateOrInsert(
            ['duty_date' => $today],
            [
                'duty_manager_id' => $managerId,
                'is_current' => true,
                'updated_at' => now(),
                'created_at' => $connection->table('duty_manager_schedules')->whereDate('duty_date', $today)->value('created_at') ?? now(),
            ]
        );

        $connection->table('duty_manager_schedules')
            ->whereDate('duty_date', '<>', $today)
            ->update(['is_current' => false]);
    }

    public function down(): void
    {
    }
};
